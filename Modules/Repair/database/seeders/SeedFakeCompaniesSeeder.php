<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;

class SeedFakeCompaniesSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        \Modules\Repair\Models\Company::factory(10)->create();
    }
}
