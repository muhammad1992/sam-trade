<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\CurrencyExchange;

class SeedFakeCurrencyExchangesSeeder extends Seeder
{
    public function run(): void
    {
        CurrencyExchange::factory()->count(100)->create();
    }
}
