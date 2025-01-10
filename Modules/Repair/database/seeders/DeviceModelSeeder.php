<?php

namespace Modules\Repair\Database\Seeders;

use Illuminate\Database\Seeder;
use Modules\Repair\Models\DeviceModel;

class DeviceModelSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'МА110Р',
            'МА110U',
            'МА309Р',
            'МА309U',
            'МА310U',
        ];

        foreach ($names as $name) {

            if (DeviceModel::where('name', $name)->exists())
                continue;

            DeviceModel::factory()->create([
                'name' => $name,
            ]);
        }
    }
}
