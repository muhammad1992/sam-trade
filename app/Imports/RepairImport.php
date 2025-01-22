<?php

namespace App\Imports;

use App\Models\Province;
use App\Models\Region;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\OnEachRow;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Row;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\Repair;
use PhpOffice\PhpSpreadsheet\Shared\Date;

class RepairImport implements OnEachRow, WithHeadingRow
{
    protected $typeId;

    public function __construct($typeId)
    {
        $this->typeId = $typeId;
    }

    /**
     * @param Row $row
     * @throws \Exception
     */
    public function onRow(Row $row)
    {
        $row = array_values($row->toArray());

        DB::beginTransaction();

        try {
            $province = Province::firstOrCreate([
                'name' => $row[1] ?? 'N/A',
            ]);

            $region = Region::firstOrCreate([
                'province_id' => $province->id,
                'name' => $row[1] ?? 'N/A',
            ]);

            $deviceType = DeviceType::find($this->typeId);

            $deviceModel = DeviceModel::firstOrCreate([
                'type_id' => $deviceType->id,
                'name' => $row[4] ?? 'N/A',
            ]);

            $device = Device::firstOrCreate([
                'model_id' => $deviceModel->id,
                'factory_number' => $row[3] ?? 'N/A'
            ]);

            Repair::create([
                'receipt_date' => Date::excelToDateTimeObject($row[0])->format('Y-m-d'),
                'province_id' => $province->id,
                'region_id' => $region->id,
                'device_id' => $device->id,
            ]);

            DB::commit();

        } catch (\Exception $e) {
            DB::rollBack();

            throw $e;
        }
    }
}
