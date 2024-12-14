<?php

namespace Modules\Repair\Database\Seeders;


use Illuminate\Database\Seeder;

class RepairDatabaseSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production')) {

            $this->call([
                CompanyAndAccountNumberSeeder::class,
            ]);

        } else {
            $this->call([
                CompanyAndAccountNumberSeeder::class,
                SeedFakeCompaniesSeeder::class,
                SeedFakeAccountNumbersSeeder::class,
                SeedFakeDeviceTypeSeeder::class,
                SeedFakeServicesSeeder::class,
                SeedFakeRepairSeeder::class,
            ]);
        }
    }
}
