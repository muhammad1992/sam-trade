<?php

namespace Modules\Trade\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Trade\Models\GoodCategory;

class GoodCategorySeeder extends Seeder
{
    public function run(): void
    {
        foreach (['Счетчики', 'Концентраторы', 'Оптические порты'] as $sortOrder => $name) {
            GoodCategory::query()->firstOrCreate(
                ['name' => $name],
                ['sort_order' => $sortOrder + 1],
            );
        }
    }
}
