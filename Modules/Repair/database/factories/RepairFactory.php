<?php

namespace Modules\Repair\Database\Factories;

use App\Models\Province;
use App\Models\Region;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Enums\RepairStatusesEnum;
use Modules\Repair\Models\Contract;
use Modules\Repair\Models\Device;
use Modules\Repair\Models\Repair;

class RepairFactory extends Factory
{
    protected $model = Repair::class;

    public function definition(): array
    {
        if (User::count()) {
            $user_id = User::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $user_id = User::factory();
        }

        //province_id
        if (Province::count()) {
            $province_id = Province::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $province_id = Province::factory();
        }

        //region_id
        if (Region::count()) {
            $region_id = Region::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $region_id = Region::factory();
        }

        return [
            'receipt_date' => Carbon::now(),
            'defect' => $this->faker->word(),
            'result' => $this->faker->word(),
            'counter_from' => $this->faker->word(),
            'status' => $this->faker->randomElement(RepairStatusesEnum::getValues()),
            'verification_date' => Carbon::now(),
            'seal_number' => $this->faker->word(),
            'gost_payment' => $this->faker->randomNumber(),
            'comment' => $this->faker->word(),
            'submitted' => $this->faker->boolean(),
            'submitted_date' => Carbon::now(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'contract_id' => Contract::factory(),
            'province_id' => $province_id,
            'region_id' => $region_id,
            'device_id' => Device::factory(),
            'repaired_by' => $user_id,
        ];
    }
}
