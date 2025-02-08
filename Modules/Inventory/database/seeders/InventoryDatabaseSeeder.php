<?php

namespace Modules\Inventory\Database\Seeders;

use Illuminate\Database\Seeder;

class InventoryDatabaseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            $this->call([WarehouseSeeder::class]);
        } else {
            $this->call([
                WarehouseSeeder::class,
                SeedFakeWarehouseTransfersSeeder::class,
                SeedFakeReceiptsSeeder::class,
                SeedFakeOutFlowsSeeder::class,
                SeedFakeSalesSeeder::class,
                SeedFakeSalePaymentSeeder::class,
            ]);
        }
    }
}
