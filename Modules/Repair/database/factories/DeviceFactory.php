<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;

class DeviceFactory extends Factory
{
    public function definition(): array
    {
        return [
            'factory_number' => $this->faker->unique()->randomNumber(8),
            'model' => $this->faker->citySuffix(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
