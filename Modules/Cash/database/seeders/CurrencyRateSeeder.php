<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;

class CurrencyRateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rates = range(12000,13000, 10);

        $date = now()->subDays(count($rates));

        foreach ($rates as $rate) {
            CurrencyRate::updateOrCreate([
                'currency_id' => Currency::USD_ID,
                'date' => $date->format('Y-m-d')
            ], [
                'rate' => $rate,
            ]);

            $date->addDay();
        }
    }
}
