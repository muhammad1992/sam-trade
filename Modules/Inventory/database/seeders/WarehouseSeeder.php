<?php

namespace Modules\Inventory\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Inventory\Models\Warehouse;

class WarehouseSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $data = [
            ['name' => 'Склад', 'status' => 1],
            ['name' => 'Офис', 'status' => 1],
        ];

        foreach ($data as $item) {
            Warehouse::firstOrCreate([
                'name' => $item['name'],
            ], [
                'status' => $item['status'],
            ]);
        }
    }
}
