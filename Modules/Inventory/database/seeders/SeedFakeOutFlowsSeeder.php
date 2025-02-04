<?php

namespace Modules\Inventory\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Inventory\Models\OutFlow;

class SeedFakeOutFlowsSeeder extends Seeder
{
    public function run(): void
    {
        $dates = collect(range(0, 100))->map(fn ($i) => now()->subDays(rand(0, 365)));

        foreach ($dates as $date) {
            OutFlow::factory()->create([
                'date' => $date
            ]);
        }
    }
} 