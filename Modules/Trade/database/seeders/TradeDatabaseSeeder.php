<?php

namespace Modules\Trade\Database\Seeders;

use Illuminate\Database\Seeder;

class TradeDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {
            return;
        }

        $this->call([
            GoodCategorySeeder::class,
            GoodSeeder::class,
        ]);
    }
}
