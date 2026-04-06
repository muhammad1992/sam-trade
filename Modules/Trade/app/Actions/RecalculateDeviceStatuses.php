<?php

namespace Modules\Trade\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;

class RecalculateDeviceStatuses
{
    use AsAction;

    public string $commandSignature = 'trade:recalculate-device-statuses';

    public string $commandDescription = 'Recalculate device statuses based on order_item_devices and receipt_devices tables';

    public function handle(): array
    {
        $soldIds = DB::table('order_item_devices')->pluck('device_id')->unique();

        $inStockIds = DB::table('receipt_devices')
            ->pluck('device_id')
            ->unique()
            ->diff($soldIds);

        $soldCount = 0;
        $inStockCount = 0;
        $pendingCount = 0;

        if ($soldIds->isNotEmpty()) {
            $soldCount = Device::whereIn('id', $soldIds)
                ->where('status', '!=', DeviceStatusEnum::Sold)
                ->update(['status' => DeviceStatusEnum::Sold]);
        }

        if ($inStockIds->isNotEmpty()) {
            $inStockCount = Device::whereIn('id', $inStockIds)
                ->where('status', '!=', DeviceStatusEnum::InStock)
                ->update(['status' => DeviceStatusEnum::InStock]);
        }

        $pendingCount = Device::whereNotIn('id', $soldIds->merge($inStockIds))
            ->where('status', '!=', DeviceStatusEnum::Pending)
            ->update(['status' => DeviceStatusEnum::Pending]);

        return [
            'sold' => $soldCount,
            'in_stock' => $inStockCount,
            'pending' => $pendingCount,
        ];
    }

    public function asCommand($command): void
    {
        $command->info('Recalculating device statuses...');

        $result = $this->handle();

        $command->info("Updated: Sold={$result['sold']}, InStock={$result['in_stock']}, Pending={$result['pending']}");
        $command->info('✓ Device statuses recalculated successfully');
    }
}
