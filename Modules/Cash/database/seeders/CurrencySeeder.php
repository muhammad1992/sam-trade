<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\Currency;

class CurrencySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $categories = [
            ['name' => 'Сум', 'code' => 'UZS'],
            ['name' => '$', 'code' => 'USD'],
//            ['name' => '€', 'code' => 'EUR'],
//            ['name' => '₽', 'code' => 'RUB'],
        ];

        foreach ($categories as $category) {
            Currency::firstOrCreate([
                'name' => $category['name'],
                'code' => $category['code']
            ]);
        }
    }
}
