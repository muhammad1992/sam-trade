<?php

namespace Database\Seeders;

use App\Models\Currency;
use App\Models\CurrencyRate;
use Illuminate\Database\Seeder;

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
