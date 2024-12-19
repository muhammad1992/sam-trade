<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\DeviceType;

class DeviceTypeSeeder extends Seeder
{
    public function run(): void
    {
        DeviceType::factory()->createMany([
            [
                'name' => 'Single Phase Meter',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [
                'name' => 'Three Phase Meter',
                'status' => 1,

                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [
                'name' => 'CT Meter',
                'status' => 1,

                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [
                'name' => 'DCU',
                'status' => 1,

                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ]
        ]);
    }
}
