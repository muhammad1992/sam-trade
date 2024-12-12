<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\AccountNumber;
use Modules\Repair\Models\Company;

class AccountNumberFactory extends Factory
{
    protected $model = AccountNumber::class;

    public function definition(): array
    {
        if (Company::count()) {
            $company_id = Company::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $company_id = Company::factory();
        }

        return [
            'account_number' => $this->faker->numerify('####################'),
            'bank_name' => $this->faker->randomElement(['Ipak yuli', 'Ipoteka']),
            'mfo' => $this->faker->numerify('#####'),
            'oked' => $this->faker->numerify('#######'),
            'phone' => $this->faker->phoneNumber(),
            'director_tin' => $this->faker->numerify('#########'),
            'director_name' => $this->faker->name('male'),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'company_id' => $company_id,
        ];
    }
}
