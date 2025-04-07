<?php

namespace Modules\Trade\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Trade\Models\Good;

class GoodFactory extends Factory
{
    protected $model = Good::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->word(),
            'sort_order' => $this->faker->numberBetween(0, 100),
            'cost' => $this->faker->numberBetween(1000, 100000),
            'price' => $this->faker->numberBetween(1000, 200000),
            'status' => $this->faker->boolean(),
        ];
    }
} 