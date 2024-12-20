<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\AccountNumber;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\Service;

class ServiceFactory extends Factory
{
    protected $model = Service::class;

    public function definition(): array
    {
        if (DeviceType::count()) {
            $type_id = DeviceType::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $type_id = DeviceType::factory();
        }

        return [
            'type_id' => $type_id,
            'name' => $this->faker->name(),
            'status' => $this->faker->randomElement([0, 1]),
            'price' => $this->faker->randomFloat(2, 1, 40),

            'title_uz' => $this->faker->word(),
            'title_ru' => $this->faker->word(),
            'description_uz' => $this->faker->text(),
            'description_ru' => $this->faker->text(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
