<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\CurrencyExchange;

class SeedFakeCurrencyExchangesSeeder extends Seeder
{
    public function run(): void
    {
        $dates = collect(range(0, 100))->map(fn ($i) => now()->subDays(rand(0, 365)));

        foreach ($dates as $date) {
            CurrencyExchange::factory()->create([
                'date' => $date
            ]);
        }
    }
}
