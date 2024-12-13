<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\DeviceCategory;
use Modules\Repair\Models\DevicePart;

class DevicePartFactory extends Factory
{
    protected $model = DevicePart::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->name(),
            'title_uz' => $this->faker->word(),
            'title_ru' => $this->faker->word(),
            'description_uz' => $this->faker->text(),
            'description_ru' => $this->faker->text(),
            'status' => $this->faker->randomNumber(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'category_id' => DeviceCategory::factory(),
        ];
    }
}
