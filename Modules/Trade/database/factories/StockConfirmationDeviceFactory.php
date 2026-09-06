<?php

namespace Modules\Trade\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Models\StockConfirmationDevice;

class StockConfirmationDeviceFactory extends Factory
{
    protected $model = StockConfirmationDevice::class;

    public function definition(): array
    {
        return [
            'stock_confirmation_id' => StockConfirmation::factory(),
            'device_status_operation_id' => DeviceStatusOperation::factory(),
            'device_id' => fn (array $attributes) => DeviceStatusOperation::findOrFail($attributes['device_status_operation_id'])->device_id,
            'snapshot' => fn (array $attributes) => DeviceStatusOperation::findOrFail($attributes['device_status_operation_id'])->after_state,
        ];
    }
}
