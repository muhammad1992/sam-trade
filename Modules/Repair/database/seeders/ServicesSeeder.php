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

        Service::factory()->createMany([
            [   'type_id' => 1,
                'name' => 'GPRS module repairing',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Base Meter repairing',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Relay repairing',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'CT repairing',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Terminals repairing',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Mechanical parts repairing',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Замена платы',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Замена батарейка',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Клемная крышка',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Прошивка (Tiebo)',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
            [   'type_id' => 1,
                'name' => 'Внешняя крышка',
                'status' => 1,
                'title_uz' => null,
                'title_ru' => null,

                'description_uz' => null,
                'description_ru' => null,
            ],
        ]);
    }
}
