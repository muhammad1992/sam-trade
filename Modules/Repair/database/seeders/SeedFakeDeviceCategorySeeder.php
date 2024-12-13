<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\DeviceCategory;
use Modules\Repair\Models\Service;

class SeedFakeDeviceCategorySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DeviceCategory::factory(10)->create();
    }
}
