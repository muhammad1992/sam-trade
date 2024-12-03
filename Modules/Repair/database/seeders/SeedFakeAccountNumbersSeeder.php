<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\AccountNumber;

class SeedFakeAccountNumbersSeeder extends Seeder
{
    public function run(): void
    {
        AccountNumber::factory()->count(10)->create();
    }
}
