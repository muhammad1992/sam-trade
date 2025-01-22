<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\ExpenseCategory;

class ExpenseCategorySeeder extends Seeder
{
    public function run(): void
    {
        $values = [
            'Офис',
            'Зарплата',
            'Транспорт',
            'Реклама',
            'Банк',
        ];

        foreach ($values as $value) {
            ExpenseCategory::create(['name' => $value]);
        }
    }
}
