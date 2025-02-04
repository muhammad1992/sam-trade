<?php

namespace Modules\Cash\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Cash\Models\Cashbox;

class ExpenseFactory extends Factory
{
    protected $model = Expense::class;

    public function definition(): array
    {
        //currency_id
        $currency = Currency::inRandomOrder()->first();

        //cashbox_id
        $cashbox = Cashbox::inRandomOrder()->first();

        //category_id
        $category = ExpenseCategory::inRandomOrder()->first();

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

            'category_id' => $category->id ?? ExpenseCategory::factory(),
            'cashbox_id' => $cashbox->id,
            'currency_id' => $currency->id,
        ];
    }
}
