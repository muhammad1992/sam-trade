<?php

namespace Modules\Trade\Console;

use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;

class ConfirmMa110pSales extends Command
{
    /** Only read when repairing snapshots created before this status was retired. */
    private const int LEGACY_STATUS = 6;

    private const string INVENTORY_KEY = 'ma110p-inventory-2026-11-13:missing';

    protected $signature = 'trade:confirm-ma110p-sales {--apply : Correct the 96 audited devices to sold without adding history}';

    protected $description = 'Confirm the audited MA110P devices as sold without creating accounting documents';

    public function handle(): int
    {
        try {
            return (new Device)->getConnection()->transaction(function (): int {
                $numbers = ReconcileMa110pInventory::MISSING;
                $devices = Device::query()->whereIn('factory_number', $numbers)
                    ->orderBy('id')->lockForUpdate()->get();
                $this->ensure($devices->count() === count($numbers)
                    && $devices->pluck('factory_number')->unique()->count() === count($numbers),
                    'The audited 96-device snapshot is incomplete or contains duplicates.');

                $recorded = DeviceStatusOperation::query()->whereIn('device_id', $devices->modelKeys())
                    ->where('source_type', (new Device)->getMorphClass())->whereColumn('source_id', 'device_id')
                    ->where('operation_type', 'adjustment')->where('operation_key', self::INVENTORY_KEY)
                    ->where('after_state->status', DeviceStatusEnum::Sold->value)->count();
                if ($recorded === count($numbers)) {
                    $this->info('These 96 sales were already confirmed. No changes made.');

                    return self::SUCCESS;
                }
                $this->ensure($recorded === 0, 'Partial sale confirmation history found. Review it before continuing.');
                $this->ensure(Good::query()->whereKey(1)->where('name', '1-Фазный MA110P')->exists(),
                    'Product #1 does not match the audited MA110P model.');
                $devices->load(['currentStatusOperation', 'orderItems' => fn ($query) => $query
                    ->whereHas('order', fn ($orders) => $orders->whereNull('orders.deleted_at'))]);

                foreach ($devices as $device) {
                    $previous = $device->currentStatusOperation;
                    $this->ensure($device->model_id === 1 && $device->barcode === $device->factory_number
                        && (int) $device->getRawOriginal('status') === self::LEGACY_STATUS && $device->active_order_id === null
                        && $device->orderItems->isEmpty() && $previous?->operation_type === 'inventory_shortage'
                        && $previous->operation_key === self::INVENTORY_KEY && $previous->cancelled_at === null
                        && $previous->source_type === $device->getMorphClass() && $previous->source_id === $device->id
                        && $previous->device_id === $device->id
                        && $previous->after_state['status'] === self::LEGACY_STATUS,
                        "Device {$device->factory_number} no longer matches the audited missing state.");
                }

                $this->info('Mark sold: 96. No new history or accounting documents.');
                if (! $this->option('apply')) {
                    $this->info('Preview only. Use --apply to correct the existing records.');

                    return self::SUCCESS;
                }

                foreach ($devices as $device) {
                    $operation = $device->currentStatusOperation;
                    $state = $operation->after_state;
                    $state['status'] = DeviceStatusEnum::Sold->value;
                    $operation->update(['operation_type' => 'adjustment', 'after_state' => $state]);
                    Device::query()->whereKey($device->id)->update(['status' => DeviceStatusEnum::Sold->value]);
                }
                $this->info('Applied: 96 devices marked sold. No history entries added.');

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
            throw ValidationException::withMessages(['inventory' => $message]);
        }
    }
}
