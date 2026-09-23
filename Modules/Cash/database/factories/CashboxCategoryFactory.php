<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Cash\Models\CashboxCategory;

/**
 * @extends Factory<CashboxCategory>
 */
class CashboxCategoryFactory extends Factory
{
    protected $model = CashboxCategory::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
        ];
    }
}
