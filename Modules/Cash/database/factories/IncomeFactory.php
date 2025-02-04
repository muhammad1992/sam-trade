<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Income;

class IncomeFactory extends Factory
{
    protected $model = Income::class;

    public function definition(): array
    {
        //currency_id
        $currency = Currency::inRandomOrder()->first();

        //cashbox_id
        $cashbox = Cashbox::inRandomOrder()->first();

        if ($currency->id == Currency::UZS_ID) {
            $amount = $this->faker->randomFloat(0, max: 100) * 1000;
        } else {
            $amount = $this->faker->randomFloat(2, max: 200);
        }

        return [
            'date' => $this->faker->date(),
            'amount' => $amount,
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'cashbox_id' => $cashbox->id,
            'currency_id' => $currency->id,
        ];
    }
}
