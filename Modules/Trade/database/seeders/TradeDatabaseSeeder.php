<?php

namespace Modules\Trade\Database\Seeders;

use Illuminate\Database\Seeder;

class TradeDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            GoodSeeder::class,
        ]);
    }
} 