<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\DefectOption;

class DefectOptionsSeeder extends Seeder
{
    public function run(): void
    {
        $options = [
            'Счетчик не включаеться',
            'Реле не работает',
            'СТ не работает',
            'Реле не работает, терминал и корпус расплавлен',
            'СТ не работает, терминал и корпус расплавлен',
        ];

        foreach ($options as $option) {
            if (DefectOption::where('name', $option)->exists())
                continue;

            DefectOption::factory()->create([
                'name' => $option,
            ]);
        }
    }
}
