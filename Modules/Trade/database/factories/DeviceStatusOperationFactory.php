<?php

namespace Modules\Trade\Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;

class DeviceStatusOperationFactory extends Factory
{
    protected $model = DeviceStatusOperation::class;

    public function definition(): array
    {
        return [
            'device_id' => Device::factory(),
            'source_type' => Device::class,
            'source_id' => fn (array $attributes) => $attributes['device_id'],
            'operation_type' => 'legacy_baseline',
            'operation_key' => (string) Str::uuid(),
            'before_state' => function (array $attributes): array {
                $device = Device::findOrFail($attributes['device_id']);

                return [
                    'status' => $device->status->value,
                    'model_id' => $device->model_id,
                    'device_package_id' => $device->device_package_id,
                    'active_order_id' => null,
                    'availability_source_type' => null,
                    'availability_source_id' => null,
                ];
            },
            'after_state' => fn (array $attributes) => $attributes['before_state'],
        ];
    }
}
