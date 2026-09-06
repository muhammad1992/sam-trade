<?php

namespace Modules\Trade\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;

class DeviceFactory extends Factory
{
    protected $model = Device::class;

    public function definition(): array
    {
        $barcode = $this->faker->unique()->numerify('023260######');

        return [
            'barcode' => $barcode,
            'factory_number' => $barcode,
            'model_id' => GoodFactory::new(),
            'status' => DeviceStatusEnum::Pending,
        ];
    }
}
