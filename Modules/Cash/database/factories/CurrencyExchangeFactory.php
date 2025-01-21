<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Repair\Models\Cashbox;

class CurrencyExchangeFactory extends Factory
{
    protected $model = CurrencyExchange::class;

    public function definition(): array
    {
        return [
            'date' => Carbon::now(),
            'amount' => $this->faker->randomFloat(),
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'from_currency_id' => Currency::factory(),
            'to_currency_id' => Currency::factory(),
            'cashbox_id' => Cashbox::factory(),
        ];
    }
}
