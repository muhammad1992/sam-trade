<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\Service;

class ServicesSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['type_id' => null, 'name' => 'Failure Analysis', 'price' => 4.5],
            ['type_id' => 1, 'name' => 'PLC module repairing', 'price' => 12],
            ['type_id' => 1, 'name' => 'RF module repairing', 'price' => 19,5],
            ['type_id' => 2, 'name' => 'PLC module repairing', 'price' => 12],
        ];

        foreach ($data as $item) {
            Service::firstOrCreate([
                'type_id' => $item['type_id'],
                'name' => $item['name'],
            ], [
                'status' => 1,
                'price' => $item['price'],
                'title_uz' => null,
                'title_ru' => null,
                'description_uz' => null,
                'description_ru' => null,
            ]);
        }
    }
}
