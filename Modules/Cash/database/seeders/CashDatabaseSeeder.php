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

            $this->call([
                ExpenseCategorySeeder::class,
            ]);

        } else {
            $this->call([
                CashboxSeeder::class,
                CurrencySeeder::class,
                CurrencyRateSeeder::class,
                ExpenseCategorySeeder::class,

                SeedFakeExpensesSeeder::class,
                SeedFakeIncomesSeeder::class,

                SeedFakeCurrencyExchangesSeeder::class,
                SeedFakeCashboxTransfersSeeder::class,
                SeedFakeSalesSeeder::class,
            ]);
        }
    }
}
