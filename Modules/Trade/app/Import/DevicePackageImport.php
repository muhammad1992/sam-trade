<?php

namespace Modules\Trade\Import;

use Exception;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Row;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;

class DevicePackageImport implements OnEachRow
{
    /**
     * @throws Exception
     */
    public function onRow(Row $row): void
    {
        $row = $row->toArray();

        $boxBarcode = trim((string) ($row[0] ?? ''));
        $deviceBarcode = trim((string) ($row[1] ?? ''));

        if (empty($boxBarcode) || empty($deviceBarcode)) {
            return;
        }

        $modelId = Device::detectModelId($deviceBarcode);

        if ($modelId === null) {
            return;
        }

        DB::beginTransaction();

        try {
            $package = DevicePackage::firstOrCreate([
                'barcode' => $boxBarcode,
            ], [
                'model_id' => $modelId,
            ]);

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

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();

            throw $e;
        }
    }
}
