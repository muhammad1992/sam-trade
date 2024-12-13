<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\DeviceCategory;

class DeviceCategoryFactory extends Factory
{
    protected $model = DeviceCategory::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'title_uz' => $this->faker->word(),
            'title_ru' => $this->faker->word(),
            'description_uz' => $this->faker->text(),
            'description_ru' => $this->faker->text(),
            'status' => $this->faker->randomElement([0, 1]),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
