<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\Currency;
use Modules\Repair\Models\Cashbox;

class CashboxTransferFactory extends Factory
{
    protected $model = CashboxTransfer::class;

    public function definition(): array
    {
        return [
            'date' => Carbon::now(),
            'amount' => $this->faker->randomFloat(),
            'note' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'from_cashbox_id' => Cashbox::factory(),
            'to_cashbox_id' => Cashbox::factory(),
            'currency_id' => Currency::factory(),
        ];
    }
}
