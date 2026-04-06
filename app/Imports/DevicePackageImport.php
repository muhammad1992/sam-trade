<?php

namespace App\Imports;

use Exception;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Row;
use Modules\Inventory\Enums\DeviceStatusEnum;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\DevicePackage;

class DevicePackageImport implements OnEachRow
{
    public function __construct(
        protected int $modelId,
    ) {}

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

        DB::beginTransaction();

        try {
            $package = DevicePackage::firstOrCreate([
                'barcode' => $boxBarcode,
            ], [
                'model_id' => $this->modelId,
            ]);

            Device::firstOrCreate([
                'barcode' => $deviceBarcode,
            ], [
                'device_package_id' => $package->id,
                'model_id' => $this->modelId,
                'factory_number' => $deviceBarcode,
                'status' => DeviceStatusEnum::InStock->value,
            ]);

            DB::commit();
        } catch (Exception $e) {
            DB::rollBack();

            throw $e;
        }
    }
}
