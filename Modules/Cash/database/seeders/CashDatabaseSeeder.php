<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;

class CashDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {

//            $this->call([
//
//            ]);

        } else {
            $this->call([
                CashboxSeeder::class,
                CurrencySeeder::class,
                CurrencyRateSeeder::class,
            ]);
        }
    }
}
