<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\DeviceModel;
use Modules\Repair\Models\DeviceType;

class DeviceModelFactory extends Factory
{
    protected $model = DeviceModel::class;

    public function definition(): array
    {
        if (DeviceType::count()) {
            $type_id = DeviceType::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $type_id = DeviceType::factory();
        }

        return [
            'name' => strtoupper($this->faker->unique()->bothify('??###?')),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'type_id' => $type_id,
        ];
    }
}
