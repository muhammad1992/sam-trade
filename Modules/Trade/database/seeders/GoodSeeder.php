<?php

namespace Modules\Trade\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;

class GoodSeeder extends Seeder
{
    public function run(): void
    {
        $goods = [
            ['name' => 'Счетчик', 'category' => 'Счетчики'],
            ['name' => 'Концентратор', 'category' => 'Концентраторы'],
            ['name' => 'Оптический порт', 'category' => 'Оптические порты'],
        ];

        foreach ($goods as $key => $good) {
            Good::create([
                'name' => $good['name'],
                'category_id' => GoodCategory::query()
                    ->where('name', $good['category'])
                    ->sole()
                    ->id,
                'price' => null,
                'cost' => null,
                'status' => true,
                'sort_order' => $key + 1,
            ]);
        }
    }
}
