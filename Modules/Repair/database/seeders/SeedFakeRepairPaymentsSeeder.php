<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\RepairPayment;

class SeedFakeRepairPaymentsSeeder extends Seeder
{
    public function run(): void
    {
        RepairPayment::factory()->count(100)->create();
    }
}
