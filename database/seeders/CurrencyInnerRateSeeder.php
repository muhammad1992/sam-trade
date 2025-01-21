<?php

namespace Database\Seeders;

use App\Models\CurrencyInnerRate;
use Illuminate\Database\Seeder;
use Modules\Cash\Models\Currency;

class CurrencyInnerRateSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $rates = range(11000,12600, 50);

        $date = now()->subMonths(count($rates));

        foreach ($rates as $rate) {
            CurrencyInnerRate::updateOrCreate([
                'currency_id' => Currency::USD_ID,
                'date' => $date->format('Y-m-d')
            ], [
                'rate' => $rate,
            ]);

            $date->addMonth();
        }
    }
}
