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

        if ($fromCurrency->id == Currency::UZS_ID) {
            $fromAmount = $this->faker->randomFloat(0, max: 100) * 1000;
        } else {
            $fromAmount = $this->faker->randomFloat(2, max: 200);
        }

        if ($toCurrency->id == Currency::UZS_ID) {
            $toAmount = $this->faker->randomFloat(0, max: 100) * 1000;
        } else {
            $toAmount = $this->faker->randomFloat(2, max: 200);
        }


        return [
            'date' => $this->faker->date(),
            'from_amount' => $fromAmount,
            'to_amount' => $toAmount,
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'from_currency_id' => $fromCurrency->id,
            'to_currency_id' => $toCurrency->id,
            'cashbox_id' => $cashbox->id,
        ];
    }
}
