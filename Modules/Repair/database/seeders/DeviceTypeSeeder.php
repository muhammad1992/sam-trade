<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\DeviceType;

class DeviceTypeSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Single Phase Meter',
            'Three Phase Meter',
            'CT Meter',
            'DCU'
        ];

        foreach ($names as $name) {

            DeviceType::firstOrCreate([
                'name' => $name,
            ], [
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ]);
        }
    }
}
