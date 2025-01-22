<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Models\Income;

class SeedFakeIncomesSeeder extends Seeder
{
    public function run(): void
    {
        Income::factory()->count(100)->create();
    }
}
