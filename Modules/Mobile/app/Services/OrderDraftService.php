<?php

namespace Modules\Mobile\Services;

use Illuminate\Support\Facades\DB;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Order;

class OrderDraftService
{
    /**
     * Mobil ПРОДАЖА: sotuv qoralamasini (draft) yaratish.
     *
     * Buyurtma `PROCESSING` (В обработке) statusida saqlanadi — narx, valyuta,
     * to'lov, chegirma yuborilmaydi (ular keyin webda to'ldiriladi). Qurilmalar
     * `InStock` holatida qoladi; ular `Sold` holatiga FAQAT webda buyurtma
     * `COMPLETED` bo'lganda o'tadi. Shu sababli sklad qoldig'i bu yerda kamaymaydi.
     *
     * @param  array{customer_id?: ?int, warehouse_id: int, date?: ?string, note?: ?string, items: list<array{item_id: int, amount?: int|float|null, barcodes?: list<string>}>}  $data
     * @return array{order_id: int, item_count: int, device_count: int}
     */
    public function save(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $warehouseId = (int) $data['warehouse_id'];

            $order = Order::create([
                'date' => $data['date'] ?? now()->format('Y-m-d'),
                'customer_id' => $data['customer_id'] ?? null,
                'warehouse_id' => $warehouseId,
                'status' => OrderStatusesEnum::PROCESSING,
                'note' => $data['note'] ?? null,
            ]);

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
                    'price' => 0,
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
            ];
        });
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
