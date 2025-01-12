<?php

namespace Modules\Repair\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Carbon;
use Modules\Repair\Models\DeviceType;
use Modules\Repair\Models\GostPayment;

class GostPaymentFactory extends Factory
{
    protected $model = GostPayment::class;

    public function definition(): array
    {
        //device_type_id
        if (DeviceType::count()) {
            $device_type_id = DeviceType::orderBy('id')->inRandomOrder()->value('id');
        } else {
            $device_type_id = DeviceType::factory();
        }
        return [
            'amount' => $this->faker->randomNumber(),
            'created_at' => Carbon::now(),
            'updated_at' => Carbon::now(),

            'device_type_id' => $device_type_id,
        ];
    }
}
