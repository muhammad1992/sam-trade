<?php

namespace Modules\Inventory\database\factories;

use Modules\Inventory\Models\SalePayment;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Models\Sale;

class SalePaymentFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     */
    protected $model = SalePayment::class;

    /**
     * Define the model's default state.
     */
    public function definition(): array
    {
        $sale_id = Sale::count() ? Sale::orderBy('id')->inRandomOrder()->value('id') : Sale::factory();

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

