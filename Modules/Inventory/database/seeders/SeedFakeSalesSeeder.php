<?php

namespace Modules\Inventory\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Inventory\Models\Sale;

class SeedFakeSalesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $dates = collect(range(0, 100))->map(fn ($i) => now()->subDays(rand(0, 365)));

        foreach ($dates as $date) {
            Sale::factory()->create([
                'date' => $date,
            ]);
        }
    }
}
