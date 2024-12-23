<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\Cashbox;
use Modules\Repair\Models\DeviceType;

class CashboxSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $names = [
            'Naqd',
            'Plastik',
            'Bank',
        ];

        foreach ($names as $name) {

            Cashbox::firstOrCreate([
                'name' => $name,
            ]);
        }
    }
}
