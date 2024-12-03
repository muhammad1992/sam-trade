<?php

namespace Modules\Repair\Database\Seeders;


use Illuminate\Database\Seeder;

class RepairDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SeedFakeCompaniesSeeder::class
        ]);
    }
}
