<?php

namespace Modules\Inventory\database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Models\Sales;

class SalePaymentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = \Modules\Inventory\Models\SalePayment::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $sale_id = Sales::count() ? Sales::orderBy('id')->inRandomOrder()->value('id') : Sales::factory();

        $currency_id = Currency::orderBy('id')->inRandomOrder()->value('id');

        $cashbox_id = Cashbox::count() ? Cashbox::orderBy('id')->inRandomOrder()->value('id') : Cashbox::factory();

        $date = $this->faker->date();

        $currency_id = 2;

        if ($currency_id == Currency::UZS_ID) {
            $amount = $this->faker->randomFloat(0, max: 400000, );
            $amount_uzs = $amount;
        } else {
            $amount = $this->faker->randomFloat(2, max: 100);
            $rate = CurrencyRate::getRate($date, $currency_id);
            $amount_uzs = $amount * $rate;
        }


        return [
            'amount' => $amount,
            'amount_uzs' => $amount_uzs,

            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'date' => $date,
            'sale_id' => $sale_id,
            'currency_id' => $currency_id,
            'cashbox_id' => $cashbox_id,
        ];
    }
}

