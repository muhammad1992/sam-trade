<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;

class CashboxTransferFactory extends Factory
{
    protected $model = CashboxTransfer::class;

    public function definition(): array
    {
        //currency_id
        $currency = Currency::inRandomOrder()->first();

        //cashbox_id
        $fromCashbox = Cashbox::inRandomOrder()->first();

        //cashbox_id
        $toCashbox = Cashbox::inRandomOrder()->whereNot('id', $fromCashbox->id)->first();

        if ($currency->id == Currency::UZS_ID) {
            $amount = $this->faker->randomFloat(0, max:  100) * 1000;
        } else {
            $amount = $this->faker->randomFloat(2, max: 200);
        }

        return [
            'date' => $this->faker->date(),
            'amount' => $amount,
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'from_cashbox_id' => $fromCashbox->id,
            'to_cashbox_id' => $toCashbox->id,
            'currency_id' => $currency->id,
        ];
    }
}
