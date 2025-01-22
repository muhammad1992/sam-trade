<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\Expense;

class SeedFakeExpensesSeeder extends Seeder
{
    public function run(): void
    {

        $attributes = [
            'date' => now(),
        ];

        Expense::factory()->count(100)->create($attributes);
    }
}
