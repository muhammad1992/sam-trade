<?php

namespace Modules\Cash\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\Cashbox;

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
