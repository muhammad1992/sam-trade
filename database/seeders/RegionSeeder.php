<?php

namespace Database\Seeders;

use App\Models\Region;
use Illuminate\Database\Seeder;

class RegionSeeder extends Seeder
{
    public function run(): void
    {
        $values = [
            [
                'name' => 'Samarqand',
                'status' => 1,
                'province_id' => 1
            ],
            [
                'name' => 'Pastdarg\'om',
                'status' => 1,
                'province_id' => 1
            ],
            [
                'name' => 'Kattaqo\'rg\'on',
                'status' => 1,
                'province_id' => 1
            ],
        ];

        foreach ($values as $value) {
            Region::create($value);
        }
    }
}
