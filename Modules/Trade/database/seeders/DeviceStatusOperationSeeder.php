<?php

namespace Modules\Trade\Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Artisan;
use RuntimeException;

class DeviceStatusOperationSeeder extends Seeder
{
    public function run(): void
    {
        if (Artisan::call('trade:initialize-device-status-history', ['--apply' => true]) !== 0) {
            throw new RuntimeException(Artisan::output());
        }
    }
}
