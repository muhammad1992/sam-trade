<?php

namespace Modules\Trade\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Trade\Models\Good;

class GoodSeeder extends Seeder
{
    public function run(): void
    {
        $goods = [
            'Шотчик',
            'Концентратор',
            'Оптический порт',
        ];
        
        foreach ($goods as $key => $good) {
            Good::create([
                'name' => $good,
                'price' => null,
                'cost' => null,
                'status' => true,
                'sort_order' => $key+1,
            ]);
        }
    }
} 