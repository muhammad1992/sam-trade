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

            // Bir xil item_id'li qatorlarni bitta receipt ga birlashtiramiz;
            // qurilmalar (receipt_devices) o'sha bitta receipt_id ga bog'lanadi.
            $groups = $this->groupRows($data['rows']);

            $receiptIds = [];
            $deviceCount = 0;

            foreach ($groups as $itemId => $group) {
                $deviceIds = $this->syncDevices($group['barcodes'], $itemId);

                $amount = $deviceIds !== [] ? max($group['amount'], (float) count($deviceIds)) : $group['amount'];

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

                $receiptIds[] = $receipt->id;
                $deviceCount += count($deviceIds);
            }

            // Korobkalar — HAR ROW uchun alohida (DevicePackage.model_id yagona;
            // bitta korobka = bitta model), shuning uchun original qatorlar bo'yicha bog'laymiz.
            $packages = $this->linkPackages($data['rows']);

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
     * Приход qatorlarini item_id bo'yicha guruhlash: amount yig'iladi,
     * barcode'lar birlashtirilib takrorlanmaydi. Shu bilan bir xil tovar
     * uchun bitta receipt yaratiladi.
     *
     * @param  list<array{item_id: int, amount?: int|float|null, barcodes?: list<string>}>  $rows
     * @return array<int, array{amount: float, barcodes: list<string>}>
     */
    private function groupRows(array $rows): array
    {
        /** @var array<int, array{amount: float, barcodes: list<string>}> $groups */
        $groups = [];

        foreach ($rows as $row) {
            $itemId = (int) $row['item_id'];
            $barcodes = $this->cleanBarcodes($row['barcodes'] ?? []);

            if (! isset($groups[$itemId])) {
                $groups[$itemId] = ['amount' => 0.0, 'barcodes' => []];
            }

            $groups[$itemId]['amount'] += (float) ($row['amount'] ?? count($barcodes));
            $groups[$itemId]['barcodes'] = array_merge($groups[$itemId]['barcodes'], $barcodes);
        }

        foreach ($groups as $itemId => $group) {
            $groups[$itemId]['barcodes'] = array_values(array_unique($group['barcodes']));
        }

        return $groups;
    }

    /**
     * Korobkalarni HAR ROW bo'yicha bog'lash (row barcode'larini o'sha row modeliga).
     * Bir xil item_id guruhlangan bo'lsa ham, korobka bog'lanishi qatorlar bo'yicha qoladi.
     *
     * @param  list<array{item_id: int, package_barcode?: ?string, barcodes?: list<string>}>  $rows
     * @return array<string, true>
     */
    private function linkPackages(array $rows): array
    {
        /** @var array<string, true> $packages */
        $packages = [];

        foreach ($rows as $row) {
            $packageBarcode = isset($row['package_barcode']) ? trim((string) $row['package_barcode']) : '';
            $barcodes = $this->cleanBarcodes($row['barcodes'] ?? []);

            if ($packageBarcode === '' || $barcodes === []) {
                continue;
            }

            $deviceIds = Device::query()->whereIn('barcode', $barcodes)->pluck('id')->all();

            if ($deviceIds !== []) {
                $this->linkDevicesToPackage($packageBarcode, (int) $row['item_id'], $deviceIds);
                $packages[$packageBarcode] = true;
            }
        }

        return $packages;
    }

    /**
     * Bo'sh/takror barcode'larni tozalash.
     *
     * @param  list<string>  $barcodes
     * @return list<string>
     */
    private function cleanBarcodes(array $barcodes): array
    {
        $clean = [];

        foreach ($barcodes as $barcode) {
            $barcode = trim((string) $barcode);
            if ($barcode !== '') {
                $clean[] = $barcode;
            }
        }

        return array_values(array_unique($clean));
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
