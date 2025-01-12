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
                DeviceTypeSeeder::class,
                ServicesSeeder::class,
                DevicePartsSeeder::class,
            ]);

        } else {
            $this->call([
                CompanyAndAccountNumberSeeder::class,
                SeedFakeCompaniesSeeder::class,
                SeedFakeAccountNumbersSeeder::class,
                DeviceTypeSeeder::class,
                DeviceModelSeeder::class,
                ServicesSeeder::class,
                DevicePartsSeeder::class,
                ResultOptionsSeeder::class,
                DefectOptionsSeeder::class,
                CashboxSeeder::class,
                GostPaymentsSeeder::class,
                SeedFakeRepairSeeder::class,
            ]);
        }
    }
}
