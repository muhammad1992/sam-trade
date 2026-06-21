<?php

namespace Modules\Mobile\Services;

use Illuminate\Support\Facades\DB;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;

class ReceiptService
{
    /**
     * Mobil ПРИХОД: qutilar/donalarni skladga qabul qilish.
     *
     * Har bir qurilma `InStock` holatida yoziladi va sklad qoldig'i
     * `ReceiptObserver` orqali oshadi. `cost` (tan narxi) mobil tomonidan
     * yuborilmaydi — keyin webda to'ldiriladi.
     *
     * @param  array{date?: ?string, warehouse_id: int, package_barcode?: ?string, rows: list<array{item_id: int, amount?: int|float|null, barcodes?: list<string>}>}  $data
     * @return array{receipt_ids: list<int>, device_count: int, package: bool}
     */
    public function save(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            $date = $data['date'] ?? now()->format('Y-m-d');
            $warehouseId = $data['warehouse_id'];
            $packageBarcode = $data['package_barcode'] ?? null;

            $receiptIds = [];
            $deviceCount = 0;
            /** @var array<int, list<int>> $deviceIdsByItem */
            $deviceIdsByItem = [];

            foreach ($data['rows'] as $row) {
                $itemId = (int) $row['item_id'];
                $deviceIds = $this->syncDevices($row['barcodes'] ?? [], $itemId);

                $amount = (float) ($row['amount'] ?? count($deviceIds));
                if ($deviceIds !== []) {
                    $amount = max($amount, count($deviceIds));
                }

                $receipt = Receipt::create([
                    'date' => $date,
                    'item_id' => $itemId,
                    'warehouse_id' => $warehouseId,
                    'cost' => null,
                    'amount' => $amount,
                ]);

                if ($deviceIds !== []) {
                    $receipt->devices()->attach($deviceIds);
                    $deviceIdsByItem[$itemId] = array_merge($deviceIdsByItem[$itemId] ?? [], $deviceIds);
                }

                $receiptIds[] = $receipt->id;
                $deviceCount += count($deviceIds);
            }

            if ($packageBarcode !== null && $deviceIdsByItem !== []) {
                foreach ($deviceIdsByItem as $itemId => $deviceIds) {
                    $this->linkDevicesToPackage($packageBarcode, $itemId, $deviceIds);
                }
            }

            return [
                'receipt_ids' => $receiptIds,
                'device_count' => $deviceCount,
                'package' => $packageBarcode !== null && $deviceIdsByItem !== [],
            ];
        });
    }

    /**
     * Barcode'lar uchun Device yozuvlarini yaratish/yangilash (InStock).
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

    /**
     * @param  list<int>  $deviceIds
     */
    private function linkDevicesToPackage(string $packageBarcode, int $itemId, array $deviceIds): void
    {
        $package = DevicePackage::updateOrCreate(
            ['barcode' => $packageBarcode],
            ['model_id' => $itemId]
        );

        Device::whereIn('id', $deviceIds)->update(['device_package_id' => $package->id]);
    }
}
