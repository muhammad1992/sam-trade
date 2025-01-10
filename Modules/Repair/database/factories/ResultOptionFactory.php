<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\ResultOption;

class ResultOptionFactory extends Factory
{
    protected $model = ResultOption::class;
    public function definition(): array
    {
        return [
            'name' => $this->faker->unique()->word,
        ];
    }
}
