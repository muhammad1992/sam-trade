<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\Service;

class ServicesSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['type_id' => null, 'name' => 'Failure Analysis', 'price' => 4.5],
            ['type_id' => 1, 'name' => 'PLC module repairing', 'price' => 12],
            ['type_id' => 1, 'name' => 'RF module repairing', 'price' => 19, 5],
            ['type_id' => 1, 'name' => 'GPRS module repairing', 'price' => 10.5],
            ['type_id' => 1, 'name' => 'Base Meter repairing', 'price' => 15],
            ['type_id' => 1, 'name' => 'Relay repairing', 'price' => 7.5],
            ['type_id' => 1, 'name' => 'CT repairing', 'price' => 12],
            ['type_id' => 1, 'name' => 'Terminals repairing', 'price' => 8],
            ['type_id' => 1, 'name' => 'Mechanical parts repairing', 'price' => 14],
            ['type_id' => 1, 'name' => 'Замена платы', 'price' => 20],
            ['type_id' => 1, 'name' => 'Замена батарейка', 'price' => 5],
            ['type_id' => 1, 'name' => 'Клемная крышка', 'price' => 3.5],
            ['type_id' => 1, 'name' => 'Прошивка (Tiebo)', 'price' => 25],
            ['type_id' => 1, 'name' => 'Внешняя крышка', 'price' => 6.5],

            ['type_id' => 2, 'name' => 'PLC module repairing', 'price' => 12],
        ];

        foreach ($data as $item) {

            if (
                Service::where('name', $item['name'])
                    ->where('type_id', $item['type_id'])
                    ->exists()
            )
                continue;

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
