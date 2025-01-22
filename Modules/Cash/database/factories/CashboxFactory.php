<?php

namespace Modules\Cash\database\factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Cash\Models\Cashbox;

class CashboxFactory extends Factory
{
    protected $model = Cashbox::class;

    public function definition(): array
    {
        return [
            'name' => $this->faker->lexify('?????'),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),
        ];
    }
}
