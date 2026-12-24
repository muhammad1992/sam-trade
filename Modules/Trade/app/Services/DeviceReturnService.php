<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceStatusOperation;

class DeviceReturnService
{
    public function __construct(private readonly DeviceStatusService $deviceStatusService) {}

    public function applyDeviceStatuses(DeviceReturn $return, bool $replace = false): void
    {
        DB::transaction(function () use ($return, $replace): void {
            DeviceReturn::query()->whereKey($return->id)->lockForUpdate()->firstOrFail();
            $hasHistory = DeviceStatusOperation::query()
                ->where('source_type', $return->getMorphClass())
                ->where('source_id', $return->id)
                ->exists();

            if ($hasHistory && ! $replace) {
                return;
            }

            if ($replace) {
                $this->deviceStatusService->cancelSource($return, reason: 'return-revised');
            }

            $operationKey = 'return:'.Str::uuid();
            foreach ($return->devices()->orderBy('devices.id')->lockForUpdate()->get() as $device) {
                $this->deviceStatusService->returnDevice($device, $return, $operationKey);
            }

            CalculateWarehouseBalanceFromDate::run($return->date->format('Y-m-d'));
        });
    }

    public function revertDeviceStatuses(DeviceReturn $return, string $reason = 'return-deleted'): void
    {
        $this->deviceStatusService->cancelSource($return, $return->devices()->pluck('devices.id')->all(), $reason);
        CalculateWarehouseBalanceFromDate::run($return->date->format('Y-m-d'));
    }
}
