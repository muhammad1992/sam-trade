<?php

namespace Modules\Trade\Import;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithChunkReading;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Services\DeviceModelResolver;

class DevicePackageImport implements ToCollection, WithChunkReading
{
    public function __construct(private readonly DeviceModelResolver $deviceModelResolver) {}

    public function collection(Collection $rows): void
    {
        DB::transaction(function () use ($rows) {
            foreach ($rows as $row) {
                $containerNumber = trim((string) ($row[0] ?? '')); // A — konteyner raqami
                $deviceBarcode = trim((string) ($row[2] ?? ''));    // C — ESN (device barcode)
                $boxBarcode = trim((string) ($row[3] ?? ''));       // D — package barcode

                if (empty($boxBarcode) || empty($deviceBarcode)) {
                    continue;
                }

                $modelId = $this->deviceModelResolver->detectModelId($deviceBarcode);

                if ($modelId === null) {
                    continue;
                }

                $package = DevicePackage::firstOrCreate([
                    'barcode' => $boxBarcode,
                ], [
                    'model_id' => $modelId,
                    'container_number' => $containerNumber ?: null,
                ]);

                if (! empty($containerNumber) && $package->container_number !== $containerNumber) {
                    $package->update(['container_number' => $containerNumber]);
                }

                $device = Device::firstOrCreate([
                    'barcode' => $deviceBarcode,
                ], [
                    'device_package_id' => $package->id,
                    'model_id' => $modelId,
                    'factory_number' => $deviceBarcode,
                    'status' => DeviceStatusEnum::Pending->value,
                ]);

                if ($device->device_package_id === null || $device->device_package_id !== $package->id) {
                    $device->update(['device_package_id' => $package->id]);
                }
            }
        });
    }

    public function chunkSize(): int
    {
        return 500;
    }
}
