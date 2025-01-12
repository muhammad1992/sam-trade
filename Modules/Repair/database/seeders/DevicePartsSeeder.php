<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\DevicePart;

class DevicePartsSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            ['type_id' => 1, 'name' => 'Замена платы', 'price' => 12],
            ['type_id' => 1, 'name' => 'Замена батарейка', 'price' => 19.5],
            ['type_id' => 1, 'name' => 'Клемная крышка', 'price' => 12],
            ['type_id' => 1, 'name' => 'Прошивка (Tiebo)', 'price' => 12],
            ['type_id' => 1, 'name' => 'Внешняя крышка', 'price' => 12],
            ['type_id' => 2, 'name' => 'Замена батайрейка', 'price' => 12],
        ];

        foreach ($data as $item) {
            $part = DevicePart::firstOrCreate([
                'name' => $item['name'],
            ], [
                'status' => 1,
                'price' => $item['price'],

                'title_uz' => null,
                'title_ru' => null,
                'description_uz' => null,
                'description_ru' => null,
            ]);

            $part->types()->attach($item['type_id']);
        }
    }
}
