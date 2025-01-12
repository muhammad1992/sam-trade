<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\Repair;

class SeedFakeRepairSeeder extends Seeder
{
    public function run(): void
    {
        Repair::factory()->count(10)->create([
            'repaired_at' => now(),
        ]);

        //usedParts


        //usedServices
    }
}
