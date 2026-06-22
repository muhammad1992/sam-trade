<?php

namespace Modules\Mobile\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Models\Receipt;
use Modules\Mobile\Exceptions\StockConflictException;
use Modules\Mobile\Services\Concerns\ResolvesScannedDevices;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;

class ReceiptService
{
    use ResolvesScannedDevices;

    /**
     * Mobil ПРИХОД: qutilar/donalarni skladga qabul qilish.
     *
     * Himoya: allaqachon skladda mavjud (`InStock`) qurilmani qayta qabul
     * qilib bo'lmaydi — butun so'rov rad etiladi (422, StockConflictException).
     * Yangi yoki qaytgan (`Sold`/`Returned`) barcode qabul qilinadi.
     *
     * Har bir qurilma `InStock` holatida yoziladi va sklad qoldig'i
     * `ReceiptObserver` orqali oshadi. `cost` (tan narxi) mobil tomonidan
     * yuborilmaydi — keyin webda to'ldiriladi.
     *
     * @param  array{date?: ?string, warehouse_id: int, rows: list<array{item_id: int, amount?: int|float|null, package_barcode?: ?string, barcodes?: list<string>}>}  $data
     * @return array{receipt_ids: list<int>, device_count: int, package_count: int}
     *
     * @throws StockConflictException
     */
    public function save(array $data): array
    {
        return DB::transaction(function () use ($data): array {
            // Qulflab yuklaymiz (lockForUpdate), shunda ikki parallel приход
            // bitta qurilmani bir vaqtda skladga qabul qila olmaydi.
            $this->assertReceivable($data['rows'], $this->loadDevicesByBarcode($data['rows']));

            $date = $data['date'] ?? now()->format('Y-m-d');
            $warehouseId = $data['warehouse_id'];

            $receiptIds = [];
            $deviceCount = 0;
            /** @var array<string, true> $packages */
            $packages = [];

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
                }

                // Korobka — HAR ROW uchun alohida, faqat shu row modeli bilan
                // (DevicePackage.model_id yagona; bitta korobka = bitta model).
                $packageBarcode = isset($row['package_barcode']) ? trim((string) $row['package_barcode']) : '';
                if ($packageBarcode !== '' && $deviceIds !== []) {
                    $this->linkDevicesToPackage($packageBarcode, $itemId, $deviceIds);
                    $packages[$packageBarcode] = true;
                }

                $receiptIds[] = $receipt->id;
                $deviceCount += count($deviceIds);
            }

            return [
                'receipt_ids' => $receiptIds,
                'device_count' => $deviceCount,
                'package_count' => count($packages),
            ];
        });
    }

    /**
     * Skanlangan barcode'larning qabulga yaroqliligini tekshirish.
     * Allaqachon skladda (`InStock`) bo'lgan qurilmani qayta qabul qilib bo'lmaydi.
     *
     * @param  list<array{barcodes?: list<string>}>  $rows
     * @param  Collection<string, Device>  $existing
     *
     * @throws StockConflictException
     */
    private function assertReceivable(array $rows, Collection $existing): void
    {
        $conflicts = [];

        foreach ($this->collectBarcodes($rows) as $barcode) {
            $device = $existing->get($barcode);

            if ($device !== null && $device->status === DeviceStatusEnum::InStock) {
                $conflicts[] = ['barcode' => $barcode, 'reason' => 'already_in_stock'];
            }
        }

        if ($conflicts !== []) {
            throw new StockConflictException(
                'Некоторые устройства уже на складе',
                'STOCK_CONFLICT',
                $conflicts,
            );
        }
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
