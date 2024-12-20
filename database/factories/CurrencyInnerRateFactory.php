<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat\Wizard\Currency;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Model>
 */
class CurrencyInnerRateFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $created_at = $this->faker->dateTimeBetween('-1 year', 'now');

        $currency_ids = \App\Models\CurrencyInnerRate::inRandomOrder()->pluck('id')->toArray();

        return [
            'currency_id' => $this->faker->randomElement($currency_ids),
            'rate' => $this->faker->randomFloat(0,12300, 15000),
            'created_at' => $created_at,
            'updated_at' => $created_at,
        ];
    }
}
