<?php

namespace Modules\Trade\Console;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;

class RepairOrder1156Devices extends Command
{
    public const array SNAPSHOT = [
        '024269031643' => 1418,
        '024269031644' => 1419,
        '024269031645' => 1420,
        '024269031647' => 1421,
    ];

    protected $signature = 'trade:repair-order-1156-devices {--apply : Restore the four audited devices to sold under order #1156}';

    protected $description = 'Repair the four MA310U-PLC sale states without adding history or accounting documents';

    public function handle(): int
    {
        try {
            return (new Device)->getConnection()->transaction(function (): int {
                $order = Order::query()->lockForUpdate()->find(1156);
                $this->ensure($order !== null && $order->status === OrderStatusesEnum::COMPLETED,
                    'Order #1156 must exist and be completed.');
                $item = OrderItem::query()->lockForUpdate()->find(2104);
                $this->ensure($item !== null && $item->order_id === 1156 && $item->item_id === 39 && (float) $item->amount === 4.0,
                    'The audited four-device sale line #2104 has changed.');
                $numbers = array_keys(self::SNAPSHOT);
                $this->ensure($item->devices()->orderBy('factory_number')->pluck('factory_number')->all() === $numbers,
                    'The devices attached to sale line #2104 have changed.');
                $devices = Device::query()->whereIn('factory_number', $numbers)->orderBy('id')->lockForUpdate()->get();
                $this->ensure($devices->count() === 4 && $devices->pluck('factory_number')->unique()->count() === 4,
                    'The four-device snapshot is incomplete or contains duplicate serial numbers.');
                $devices->load(['currentStatusOperation', 'orderItems' => fn ($query) => $query
                    ->whereHas('order', fn ($orders) => $orders->whereNull('orders.deleted_at'))]);
                $changes = [];

                foreach ($devices as $device) {
                    $this->ensure($device->model_id === 39 && $device->barcode === $device->factory_number
                        && $device->orderItems->count() === 1 && $device->orderItems->first()->id === 2104,
                        "Device {$device->factory_number} has a conflicting identity or sale link.");
                    $operation = $device->currentStatusOperation;
                    $state = $operation?->after_state;
                    if ($device->status === DeviceStatusEnum::Sold && $device->active_order_id === 1156
                        && $state !== null && $state['status'] === DeviceStatusEnum::Sold->value
                        && $state['active_order_id'] === 1156) {
                        continue;
                    }

                    $this->ensure($device->status === DeviceStatusEnum::InStock && $device->active_order_id === null
                        && $operation !== null && $operation->id === self::SNAPSHOT[$device->factory_number]
                        && $operation->device_id === $device->id && $operation->operation_type === 'placement'
                        && $operation->cancelled_at === null
                        && $state['status'] === DeviceStatusEnum::InStock->value && $state['active_order_id'] === null
                        && $state['model_id'] === $device->model_id && $state['device_package_id'] === $device->device_package_id,
                        "Device {$device->factory_number} has changed since the audit; review it manually.");
                    $changes[] = $device;
                }

                $count = count($changes);
                $this->info("Repair: {$count} devices; completed order: #1156. No new history or accounting documents.");
                if (! $this->option('apply') || $count === 0) {
                    $this->info($count === 0 ? 'Nothing to change.' : 'Preview only. Use --apply to repair these devices.');

                    return self::SUCCESS;
                }

                foreach ($changes as $device) {
                    $operation = $device->currentStatusOperation;
                    $state = $operation->after_state;
                    $state['status'] = DeviceStatusEnum::Sold->value;
                    $state['active_order_id'] = 1156;
                    $operation->update(['after_state' => $state]);
                    Device::query()->whereKey($device->id)->update([
                        'status' => DeviceStatusEnum::Sold->value, 'active_order_id' => 1156,
                    ]);
                }
                $this->info("Applied: {$count} devices restored to sold under order #1156.");

                return self::SUCCESS;
            }, 3);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->implode(' '));

            return self::FAILURE;
        }
    }

    private function ensure(bool $condition, string $message): void
    {
        if (! $condition) {
            throw ValidationException::withMessages(['devices' => $message]);
        }
    }
}
