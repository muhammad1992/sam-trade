<?php

namespace App\Imports;

use App\Models\Province;
use App\Models\Region;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\Repair;

class RepairImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        $province = Province::firstOrCreate(['name' => $row['oblasti'] ?? 'N/A']);
        $region = Region::firstOrCreate(['name' => $row['region'] ?? 'N/A']);
        $deviceModel = DeviceModel::firstOrCreate(['name' => $row['tip_ustroystva'] ?? 'N/A']);
        $device = Device::firstOrCreate(['model_id' => $deviceModel->id]);

        return new Repair([
            'receipt_date'   => $row['data_priema'] ?? now(),
            'province_id'    => $province->id,
            'region_id'      => $region->id,
            'factory_number' => $row['№_dcu'] ?? 'N/A',
            'device_id'      => $device->id,
        ]);
    }
}
