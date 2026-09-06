<?php

namespace Modules\Trade\Database\Seeders;

use Illuminate\Database\Seeder;

class StockConfirmationDeviceSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(StockConfirmationSeeder::class);
    }
}
