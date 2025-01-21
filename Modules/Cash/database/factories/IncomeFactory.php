<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Income;
use Modules\Repair\Models\Cashbox;

class IncomeFactory extends Factory
{
    protected $model = Income::class;

    public function definition(): array
    {
        //currency_id
        $currency = Currency::inRandomOrder()->first();

        //cashbox_id
        $cashbox = Cashbox::inRandomOrder()->first();

        return [
            'date' => Carbon::now(),
            'amount' => $this->faker->randomFloat(),
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'cashbox_id' => $cashbox->id,
            'currency_id' => $currency->id,
        ];
    }
}
