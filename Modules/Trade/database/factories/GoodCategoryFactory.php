<?php

namespace Modules\Trade\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Trade\Models\GoodCategory;

/**
 * @extends Factory<GoodCategory>
 */
class GoodCategoryFactory extends Factory
{
    protected $model = GoodCategory::class;

    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(2, true),
            'sort_order' => 1000,
        ];
    }
}
