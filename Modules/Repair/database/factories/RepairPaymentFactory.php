<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;

class RepairPaymentFactory extends Factory
{
    protected $model = RepairPayment::class;

    public function definition(): array
    {
        $repair_id = Repair::count() ? Repair::orderBy('id')->inRandomOrder()->value('id') : Repair::factory();

        $currency_id = Currency::orderBy('id')->inRandomOrder()->value('id');

        $cashbox_id = Cashbox::count() ? Cashbox::orderBy('id')->inRandomOrder()->value('id') : Cashbox::factory();

        $date = $this->faker->date();

        $currency_id = 2;
        $date = '2024-10-15';

        if ($currency_id == Currency::UZS_ID) {
            $amount = $this->faker->randomFloat(0, max: 400000, );
            $amount_uzs = $amount;
        } else {
            $amount = $this->faker->randomFloat(2, max: 100);
            $rate = CurrencyRate::getRate($date, $currency_id);
            $amount_uzs = $amount * $rate;
        }

        return [
            'date' => $date,
            'for_diagnostics' => $this->faker->boolean(),
            'amount' => $amount,
            'amount_uzs' => $amount_uzs,

            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'repair_id' => $repair_id,
            'currency_id' => $currency_id,
            'cashbox_id' => $cashbox_id,
        ];
    }
}
