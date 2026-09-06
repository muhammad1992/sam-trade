<?php

namespace Modules\Mobile\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Currency;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Mobile\Exceptions\StockConflictException;
use Modules\Mobile\Services\Concerns\ResolvesScannedDevices;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;

class OrderDraftService
{
    use ResolvesScannedDevices;

    public function __construct(private readonly CurrencyRateService $currencyRateService) {}

    /**
     * Mobil ПРОДАЖА: sotuv qoralamasini (draft) yaratish.
     *
     * Himoya: faqat skladda mavjud (`InStock`) qurilmalarni sotish mumkin.
     * Sotilgan (`Sold`) yoki skladda yo'q barcode bo'lsa — butun so'rov rad
     * etiladi (422, StockConflictException). Qurilma `InStock` qoladi; `Sold`
     * ga FAQAT webda buyurtma `COMPLETED` bo'lganda o'tadi.
     *
     * Narx katalogdan (`goods.price`) avtomat to'ldiriladi va UZS'ga
     * konvertatsiya qilinadi. To'lov/сдача/chegirma mobil tomonidan yuborilmaydi.
     *
     * @param  array{customer_id?: ?int, warehouse_id: int, date?: ?string, note?: ?string, items: list<array{item_id: int, amount?: int|float|null, barcodes?: list<string>}>}  $data
     * @return array{order_id: int, item_count: int, device_count: int, total_amount: float, regrouped: list<array{barcode: string, from_item_id: int, to_item_id: int}>}
     *
     * @throws StockConflictException
     */
    public function save(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            // Qurilmalarni transaksiya ichida qulflab yuklaymiz (lockForUpdate),
            // shunda ikki parallel sotuv bitta qurilmani band qila olmaydi.
            $devices = $this->loadDevicesByBarcode($data['items']);
            $this->assertSellable($data['items'], $devices);

            $warehouseId = (int) $data['warehouse_id'];
            $currencyId = Currency::UZS_ID;
            $date = $data['date'] ?? now()->format('Y-m-d');

            $order = Order::create([
                'date' => $date,
                'customer_id' => $data['customer_id'] ?? null,
                'warehouse_id' => $warehouseId,
                'currency_id' => $currencyId,
                'status' => OrderStatusesEnum::PROCESSING,
                'note' => $data['note'] ?? null,
            ]);

            $goods = $this->loadGoods($data['items'], $devices);

            // Barcode'li qurilmalar haqiqiy model bo'yicha, barcode'siz qoldiq
            // esa mijoz yuborgan Товар bo'yicha guruhlanadi.
            $groupedItems = $this->groupItems($data['items'], $devices);
            $groups = $groupedItems['groups'];

            $itemCount = 0;
            $deviceCount = 0;

            foreach ($groups as $itemId => $group) {
                $deviceIds = $group['device_ids'];
                $amount = $deviceIds !== [] ? max($group['amount'], count($deviceIds)) : $group['amount'];

                $orderItem = $order->items()->create([
                    'item_id' => $itemId,
                    'amount' => $amount,
                    'price' => $this->resolvePrice($goods[$itemId] ?? null, $currencyId, $date),
                    'warehouse_id' => $warehouseId,
                ]);

                if ($deviceIds !== []) {
                    $orderItem->devices()->sync($deviceIds);
                }

                $itemCount++;
                $deviceCount += count($deviceIds);
            }

            // Bog'langan qurilmalar buyurtma statusiga qarab band qilinadi
            // (PROCESSING -> Reserved). Shu sababli ular boshqa sotuvga sotilmaydi.
            $linkedIds = DB::table('order_item_devices as oid')
                ->join('order_items as oi', 'oi.id', '=', 'oid.order_item_id')
                ->where('oi.order_id', $order->id)
                ->pluck('oid.device_id')
                ->all();

            if ($linkedIds !== []) {
                RecalculateDeviceStatuses::run($linkedIds);
            }

            return [
                'order_id' => $order->id,
                'item_count' => $itemCount,
                'device_count' => $deviceCount,
                'total_amount' => (float) $order->refresh()->total_amount,
                'regrouped' => $groupedItems['regrouped'],
            ];
        });
    }

    /**
     * Skanlangan barcode'larning sotuvga yaroqliligini tekshirish.
     * Faqat skladda mavjud (`InStock`) qurilmalar sotiladi.
     *
     * @param  list<array{barcodes?: list<string>}>  $items
     * @param  Collection<string, Device>  $devices
     *
     * @throws StockConflictException
     */
    private function assertSellable(array $items, Collection $devices): void
    {
        $conflicts = [];

        foreach ($this->collectBarcodes($items) as $barcode) {
            $device = $devices->get($barcode);

            if ($device === null) {
                $conflicts[] = ['barcode' => $barcode, 'reason' => 'not_in_stock'];
            } elseif ($device->status !== DeviceStatusEnum::InStock) {
                $conflicts[] = [
                    'barcode' => $barcode,
                    'reason' => match ($device->status) {
                        DeviceStatusEnum::Sold => 'sold',
                        DeviceStatusEnum::Reserved => 'reserved',
                        default => 'not_in_stock',
                    },
                ];
            }
        }

        if ($conflicts !== []) {
            throw new StockConflictException(
                'Некоторые устройства нельзя продать (продано или нет на складе)',
                'STOCK_CONFLICT',
                $conflicts,
            );
        }
    }

    /**
     * Barcode'li qurilmalarni haqiqiy modeli bo'yicha guruhlaydi. Qatorning
     * barcode bilan qoplanmagan miqdori mijoz yuborgan Товар'da qoladi.
     *
     * @param  list<array{item_id: int, amount?: int|float|null, barcodes?: list<string>}>  $items
     * @param  Collection<string, Device>  $devices
     * @return array{
     *     groups: array<int, array{amount: int, device_ids: list<int>}>,
     *     regrouped: list<array{barcode: string, from_item_id: int, to_item_id: int}>
     * }
     */
    private function groupItems(array $items, Collection $devices): array
    {
        /** @var array<int, array{amount: int, device_ids: list<int>}> $groups */
        $groups = [];
        /** @var array<string, array{barcode: string, from_item_id: int, to_item_id: int}> $regrouped */
        $regrouped = [];

        foreach ($items as $item) {
            $requestedItemId = (int) $item['item_id'];
            $barcodes = collect($item['barcodes'] ?? [])
                ->map(static fn ($barcode): string => trim((string) $barcode))
                ->filter()
                ->unique()
                ->values();

            foreach ($barcodes as $barcode) {
                $device = $devices->get($barcode);

                if ($device === null) {
                    continue;
                }

                $actualItemId = (int) $device->model_id;
                $groups[$actualItemId] ??= ['amount' => 0, 'device_ids' => []];
                $groups[$actualItemId]['amount']++;
                $groups[$actualItemId]['device_ids'][] = $device->id;

                if ($actualItemId !== $requestedItemId) {
                    $regrouped[$barcode] = [
                        'barcode' => $barcode,
                        'from_item_id' => $requestedItemId,
                        'to_item_id' => $actualItemId,
                    ];
                }
            }

            $requestedAmount = (int) ($item['amount'] ?? $barcodes->count());
            $unscannedAmount = max(0, $requestedAmount - $barcodes->count());

            if ($unscannedAmount > 0 || $barcodes->isEmpty()) {
                $groups[$requestedItemId] ??= ['amount' => 0, 'device_ids' => []];
                $groups[$requestedItemId]['amount'] += $unscannedAmount;
            }
        }

        foreach ($groups as $itemId => $group) {
            $groups[$itemId]['device_ids'] = array_values(array_unique($group['device_ids']));
        }

        return [
            'groups' => $groups,
            'regrouped' => array_values($regrouped),
        ];
    }

    /**
     * Buyurtmadagi barcha tovarlarni bir so'rovda yuklash (N+1 oldini olish).
     *
     * @param  list<array{item_id: int}>  $items
     * @param  Collection<string, Device>  $devices
     * @return Collection<int, Good>
     */
    private function loadGoods(array $items, Collection $devices): Collection
    {
        $ids = collect($items)
            ->pluck('item_id')
            ->merge($devices->pluck('model_id'))
            ->map(static fn ($itemId): int => (int) $itemId)
            ->unique()
            ->values();

        return Good::query()->whereIn('id', $ids)->get()->keyBy('id');
    }

    /**
     * Tovar narxini katalogdan olib, buyurtma valyutasiga konvertatsiya qilish.
     */
    private function resolvePrice(?Good $good, int $orderCurrencyId, string $date): float
    {
        if ($good === null) {
            return 0.0;
        }

        $goodCurrencyId = $good->currency_id ?? $orderCurrencyId;

        return $this->currencyRateService->convert((float) $good->price, (int) $goodCurrencyId, $orderCurrencyId, $date);
    }
}
