<?php

namespace Database\Seeders;

use App\Models\Currency;
use Illuminate\Database\Seeder;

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
