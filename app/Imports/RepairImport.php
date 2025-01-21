<?php

namespace App\Imports;

use App\Models\Province;
use App\Models\Region;
use Maatwebsite\Excel\Concerns\ToModel;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\Repair;

class RepairImport implements ToModel, WithHeadingRow
{
    public function model(array $row)
    {
        //todo: ustunlarni yoki qiymatlarini tartib raqamiga ko'ra olish
        $province = Province::where('name', $row['oblast'])->first();

        if (!$province) {
            $province = Province::create([
                'name' => $row['oblast'] ?? 'N/A',
            ]);
        }

        //todo add province_id to region where clause
        $region = Region::where('name', $row['region'] ?? 'N/A')->first();

        if (!$region) {
            $region = Region::create([
                'name' => $row['region'] ?? 'N/A',
                'province_id' => $province->id,
            ]);
        }

        //device type modaldan keladi
        $deviceType = DeviceType::where('name', $row['tip_ustroistva'] ?? 'N/A')->first();

        if (!$deviceType) {
            $deviceType = DeviceType::create([
                'name' => $row['tip_ustroistva'] ?? 'N/A',
            ]);
        }

        $deviceModel = DeviceModel::where('name', $deviceType->name)->first();
        if (!$deviceModel) {
            $deviceModel = DeviceModel::create([
                'type_id' => $deviceType->id,
                'name' => $deviceType->name,
            ]);
        }

        $device = Device::create([
            'model_id' => $deviceModel->id,
            'factory_number' => $row['dcu'] ?? 'N/A'
        ]);

        return new Repair([
            'receipt_date' => \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row['data_priema'])->format('Y-m-d'),
            'province_id' => $province->id,
            'region_id' => $region->id,
            'factory_number' => $row['dcu'] ?? 'N/A',
            'device_id' => $device->id,
            'defect' => $deviceModel->name,
        ]);
    }
}
