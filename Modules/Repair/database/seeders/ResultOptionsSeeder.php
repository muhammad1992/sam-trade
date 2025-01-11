<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\ResultOption;

class ResultOptionsSeeder extends Seeder
{
    public function run(): void
    {
        $options = [
            'Заменено реле.',
            'Заменено СТ.',
            'Заменено терминал.',
        ];

        foreach ($options as $option) {
            if (ResultOption::where('name', $option)->exists())
                continue;

            ResultOption::factory()->create([
                'name' => $option,
            ]);
        }
    }
}
