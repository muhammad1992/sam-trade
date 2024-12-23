<?php

namespace Database\Seeders;

use App\Models\Province;
use Illuminate\Database\Seeder;

class ProvinceSeeder extends Seeder
{
    public function run(): void
    {
        $names = ['Samarqand', 'Buxoro', 'Toshkent', 'Xorazm', 'Qoraqalpog`iston Respublikasi', 'Andijon', 'Namangan'];

        foreach ($names as $name) {
            Province::create([
                'name' => $name,
                'status' => 1
            ]);
        }
    }
}
