<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\CashboxTransfer;

class SeedFakeCashboxTransfersSeeder extends Seeder
{
    public function run(): void
    {
        CashboxTransfer::factory()->count(100)->create();
    }
}
