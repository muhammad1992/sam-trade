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

        $this->call(CashDatabaseSeeder::class);
        $this->call(RepairDatabaseSeeder::class);
        $this->call(InventoryDatabaseSeeder::class);
        $this->call(TradeDatabaseSeeder::class);

//        User::factory()->create([
//            'name' => 'Test User',
//            'email' => 'test@example.com',
//        ]);
    }
}
