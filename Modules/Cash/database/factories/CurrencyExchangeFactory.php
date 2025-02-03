<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyExchange;

class CurrencyExchangeFactory extends Factory
{
    protected $model = CurrencyExchange::class;

    public function definition(): array
    {

        //currency_id
        $fromCurrency = Currency::inRandomOrder()->first();

        //currency_id
        $toCurrency = Currency::inRandomOrder()->whereNot('id', $fromCurrency->id)->first();

        //cashbox_id
        $cashbox = Cashbox::inRandomOrder()->first();

        return [
            'date' => $this->faker->date(),
            'from_amount' => $this->faker->randomFloat(2),
            'to_amount' => $this->faker->randomFloat(2),
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'from_currency_id' => $fromCurrency->id,
            'to_currency_id' => $toCurrency->id,
            'cashbox_id' => $cashbox->id,
        ];
    }
}
