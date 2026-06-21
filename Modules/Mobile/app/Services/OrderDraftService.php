<?php

namespace Modules\Mobile\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Currency;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;

class OrderDraftService
{
    public function __construct(private readonly CurrencyRateService $currencyRateService) {}

    /**
     * Mobil ПРОДАЖА: sotuv qoralamasini (draft) yaratish.
     *
     * Buyurtma `PROCESSING` (В обработке) statusida saqlanadi. Narx har bir tovar
     * uchun katalogdan (`goods.price`) AVTOMAT to'ldiriladi va buyurtma valyutasiga
     * (UZS) konvertatsiya qilinadi — web bilan bir xil. To'lov/сдача/chegirma esa
     * mobil tomonidan yuborilmaydi (webda kiritiladi). Qurilmalar `InStock` qoladi;
     * ular `Sold` ga FAQAT webda buyurtma `COMPLETED` bo'lganda o'tadi.
     *
     * @param  array{customer_id?: ?int, warehouse_id: int, date?: ?string, note?: ?string, items: list<array{item_id: int, amount?: int|float|null, barcodes?: list<string>}>}  $data
     * @return array{order_id: int, item_count: int, device_count: int, total_amount: float}
     */
    public function save(array $data): array
    {
        return DB::transaction(function () use ($data): array {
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

            $goods = $this->loadGoods($data['items']);

            $itemCount = 0;
            $deviceCount = 0;

            foreach ($data['items'] as $item) {
                $itemId = (int) $item['item_id'];
                $deviceIds = $this->syncDevices($item['barcodes'] ?? [], $itemId);

                $amount = (float) ($item['amount'] ?? count($deviceIds));
                if ($deviceIds !== []) {
                    $amount = max($amount, count($deviceIds));
                }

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

            return [
                'order_id' => $order->id,
                'item_count' => $itemCount,
                'device_count' => $deviceCount,
                'total_amount' => (float) $order->refresh()->total_amount,
            ];
        });
    }

    /**
     * Buyurtmadagi barcha tovarlarni bir so'rovda yuklash (N+1 oldini olish).
     *
     * @param  list<array{item_id: int}>  $items
     * @return Collection<int, Good>
     */
    private function loadGoods(array $items): Collection
    {
        $ids = array_values(array_unique(array_map(static fn (array $item): int => (int) $item['item_id'], $items)));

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

    /**
     * Barcode'lar uchun Device yozuvlarini yaratish/yangilash.
     *
     * Qurilma `InStock` holatida qoladi — qoralama uni `Sold` qilmaydi.
     *
     * @param  list<string>  $barcodes
     * @return list<int>
     */
    private function syncDevices(array $barcodes, int $itemId): array
    {
        $deviceIds = [];

        foreach ($barcodes as $barcode) {
            $barcode = trim($barcode);
            if ($barcode === '') {
                continue;
            }

            $device = Device::updateOrCreate(
                ['barcode' => $barcode],
                [
                    'factory_number' => $barcode,
                    'model_id' => $itemId,
                    'status' => DeviceStatusEnum::InStock,
                ]
            );

            $deviceIds[] = $device->id;
        }

        return $deviceIds;
    }
}
