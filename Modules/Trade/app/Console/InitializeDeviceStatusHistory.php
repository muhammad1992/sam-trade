<?php

namespace Modules\Trade\Console;

use Illuminate\Console\Command;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Services\DeviceStatusService;

class InitializeDeviceStatusHistory extends Command
{
    protected $signature = 'trade:initialize-device-status-history {--apply : Preserve existing states as the initial history; requires maintenance mode}';

    protected $description = 'Audit device identities and legacy states, optionally initialize their history without changing stock';

    public function handle(DeviceStatusService $statuses): int
    {
        $apply = (bool) $this->option('apply');
        if ($apply && ! app()->isDownForMaintenance() && ! app()->environment('testing')) {
            $this->error('Pause application writes and enter maintenance mode before applying the baseline.');

            return self::FAILURE;
        }

        $counts = ['devices' => 0, 'initialized' => 0, 'already_initialized' => 0, 'identity_conflicts' => 0, 'invalid_statuses' => 0, 'unresolved_sale_owners' => 0];
        Device::query()->chunkById(200, function ($devices) use (&$counts, $statuses, $apply): void {
            foreach ($devices as $device) {
                $counts['devices']++;
                if (! $device->factory_number || $device->factory_number !== $device->barcode) {
                    $counts['identity_conflicts']++;
                }
                $status = DeviceStatusEnum::tryFrom((int) $device->getRawOriginal('status'));
                if ($status === null) {
                    $counts['invalid_statuses']++;

                    continue;
                }
                if ($device->current_status_operation_id) {
                    $counts['already_initialized']++;
                } elseif ($apply) {
                    $statuses->baseline($device);
                    $device->refresh();
                    $counts['initialized']++;
                }
                if (in_array($status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true) && ! $device->active_order_id) {
                    $counts['unresolved_sale_owners']++;
                }
            }
        });
        $counts['in_stock_with_completed_order'] = Device::query()->where('status', DeviceStatusEnum::InStock)
            ->whereHas('orderItems.order', fn ($query) => $query->where('status', OrderStatusesEnum::COMPLETED))->count();
        $counts['duplicate_factory_number_groups'] = Device::query()->whereNotNull('factory_number')->where('factory_number', '!=', '')
            ->select('factory_number')->groupBy('factory_number')->havingRaw('COUNT(*) > 1')->get()->count();

        $this->line(json_encode($counts, JSON_THROW_ON_ERROR));
        $this->info($apply ? 'Existing statuses preserved. Review reported conflicts separately.' : 'Read-only audit. No status or quantity was changed.');

        return $counts['invalid_statuses'] > 0 ? self::FAILURE : self::SUCCESS;
    }
}
