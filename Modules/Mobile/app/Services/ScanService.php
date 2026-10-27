<?php

namespace Modules\Mobile\Services;

use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Services\DeviceModelResolver;

class ScanService
{
    public function __construct(private readonly DeviceModelResolver $deviceModelResolver) {}

    /**
     * Bitta barcode'ni tahlil qilish.
     *
     * Natija doim `found` va `isPackage` kalitlarini qaytaradi, shunda
     * mobil ilova "quti topilmadi" va "dona topilmadi" holatlarini ajrata oladi.
     *
     * @return array<string, mixed>
     */
    public function scan(string $barcode): array
    {
        $barcode = trim($barcode);

        if (str_starts_with($barcode, 'C')) {
            return $this->scanPackage($barcode);
        }

        return $this->scanDevice($barcode);
    }

    /**
     * Bir nechta barcode'ni tahlil qilish (ML Kit foto-skan natijasi uchun).
     *
     * @param  list<string>  $barcodes
     * @return list<array<string, mixed>>
     */
    public function scanMany(array $barcodes): array
    {
        return array_map(fn (string $barcode): array => $this->scan($barcode), $barcodes);
    }

    /**
     * @return array<string, mixed>
     */
    private function scanPackage(string $barcode): array
    {
        $package = DevicePackage::with('devices')->where('barcode', $barcode)->first();

        if (! $package) {
            return ['found' => false, 'isPackage' => true, 'barcode' => $barcode];
        }

        $good = Good::find($package->model_id);
        $devices = $package->devices->values();

        return [
            'found' => true,
            'isPackage' => true,
            'barcode' => $barcode,
            'item_id' => $package->model_id,
            'item_name' => $good?->name ?? '',
            'units_per_package' => $good?->units_per_package,
            'barcodes' => $devices->pluck('barcode')->all(),
            // Приход Korobka rejimi qaysi donani belgilashni holatga qarab hal qiladi; tartib `barcodes` bilan bir xil.
            'devices' => $devices->map(fn (Device $device): array => [
                'barcode' => $device->barcode,
                'status' => $device->status?->value,
            ])->all(),
            'amount' => $devices->count() ?: 1,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function scanDevice(string $barcode): array
    {
        $device = Device::with(['model', 'package'])->where('barcode', $barcode)->first();

        if ($device) {
            return [
                'found' => true,
                'isPackage' => false,
                'device_id' => $device->id,
                'barcode' => $device->barcode,
                'factory_number' => $device->factory_number,
                'package_barcode' => $device->package?->barcode,
                'item_id' => $device->model_id,
                'item_name' => $device->model?->name ?? '',
                'units_per_package' => $device->model?->units_per_package,
                'status' => $device->status?->value, // 1=InStock (sotsa bo'ladi), 2=Reserved (band), 3=Sold
            ];
        }

        $modelId = $this->deviceModelResolver->detectModelId($barcode);

        if ($modelId !== null) {
            $good = Good::find($modelId);

            return [
                'found' => false,
                'isPackage' => false,
                'barcode' => $barcode,
                'item_id' => $modelId,
                'item_name' => $good?->name ?? '',
                'units_per_package' => $good?->units_per_package,
            ];
        }

        return ['found' => false, 'isPackage' => false, 'barcode' => $barcode];
    }
}
