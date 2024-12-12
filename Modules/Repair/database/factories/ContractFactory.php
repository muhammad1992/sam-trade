<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\AccountNumber;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;

class ContractFactory extends Factory
{
    protected $model = Contract::class;

    public function definition(): array
    {
        if (AccountNumber::count()) {
            $account_number_id = AccountNumber::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $account_number_id = AccountNumber::factory();
        }

        return [
            'number' => $this->faker->numerify('###'),
            'date' => $this->faker->date(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'contragent_id' => Contragent::factory(),
            'account_number_id' => $account_number_id,
        ];
    }
}
