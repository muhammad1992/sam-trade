<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Cash\Models\CurrencyRate;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class CurrencyRateFactory extends Factory
{
    protected $model = CurrencyRate::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $created_at = $this->faker->dateTimeBetween('-1 year', 'now');

        $currency_ids = \Modules\Cash\Models\Currency::inRandomOrder()->pluck('id')->toArray();

        return [
            'currency_id' => $this->faker->randomElement($currency_ids),
            'rate' => $this->faker->randomFloat(0, 12000, 13000),
            'created_at' => $created_at,
            'updated_at' => $created_at,
        ];
    }
}
