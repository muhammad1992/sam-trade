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
    protected $typeId;

    public function __construct($typeId)
    {
        $this->typeId = $typeId;
    }

    public function model(array $row)
    {
        $row = array_values($row);

        $province = Province::where('name', $row[1])->first();

        if (!$province) {
            $province = Province::create([
                'name' => $row[1] ?? 'N/A',
            ]);
        }

        $region = Region::where('name', $row[2] ?? 'N/A')
            ->where('province_id', $province->id)
            ->first();

        if (!$region) {
            $region = Region::create([
                'name' => $row[2] ?? 'N/A',
                'province_id' => $province->id,
            ]);
        }

        $deviceType = DeviceType::find($this->typeId);

        $deviceModel = DeviceModel::where('name', $row[4] ?? 'N/A')->first();
        if (!$deviceModel) {
            $deviceModel = DeviceModel::create([
                'type_id' => $deviceType->id,
                'name' => $row[4] ?? 'N/A',
            ]);
        }

        $device = Device::create([
            'model_id' => $deviceModel->id,
            'factory_number' => $row[3] ?? 'N/A'
        ]);

        return new Repair([
            'receipt_date' => \PhpOffice\PhpSpreadsheet\Shared\Date::excelToDateTimeObject($row[0])->format('Y-m-d'),
            'province_id' => $province->id,
            'region_id' => $region->id,
            'factory_number' => $row[3] ?? 'N/A',
            'device_id' => $device->id,
            'defect' => $deviceModel->name,
        ]);
    }
}
