<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\Company;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Contragent;
use Modules\Repair\Models\Device;

class ContractFactory extends Factory
{
    protected $model = Contract::class;

    public function definition(): array
    {
        $company_id = Company::orderBy('id')->first()->id;

        return [
            'number' => $this->faker->numerify('###'),
            'date' => $this->faker->date(),
            'defect' => $this->faker->word(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'contragent_id' => Contragent::factory(),
            'device_id' => Device::factory(),
            'company_id' => $company_id,
        ];
    }
}
