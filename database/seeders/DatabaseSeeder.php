<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Cash\Database\Seeders\CashDatabaseSeeder;
use Modules\Inventory\Database\Seeders\InventoryDatabaseSeeder;
use Modules\Repair\Database\Seeders\RepairDatabaseSeeder;
use Modules\Trade\Database\Seeders\TradeDatabaseSeeder;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // User::factory(10)->create();

        $this->call(\Database\Seeders\RoleSeeder::class);
        $this->call(\Database\Seeders\UserSeeder::class);

        $this->call(ProvinceSeeder::class);
        $this->call(RegionSeeder::class);

        // Read the module statuses from the JSON file
        $moduleStatuses = json_decode(file_get_contents(base_path('modules_statuses.json')), true);

        // Conditionally call seeders based on module statuses
        if ($moduleStatuses['Cash'] ?? false) {
            $this->call(CashDatabaseSeeder::class);
        }

        if ($moduleStatuses['Repair'] ?? false) {
            $this->call(RepairDatabaseSeeder::class);
        }

        if ($moduleStatuses['Trade'] ?? false) {
            $this->call(TradeDatabaseSeeder::class);
        }

        if ($moduleStatuses['Inventory'] ?? false) {
            $this->call(InventoryDatabaseSeeder::class);
        }
    }
}
