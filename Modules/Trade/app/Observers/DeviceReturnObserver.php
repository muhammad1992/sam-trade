<?php

namespace Modules\Trade\Observers;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Services\DeviceReturnService;

class DeviceReturnObserver
{
    public function __construct(private readonly DeviceReturnService $service) {}

    public function updated(DeviceReturn $return): void
    {
        if ($return->wasChanged('is_resellable')) {
            $this->service->applyDeviceStatuses($return, replace: true);
        }

        if ($return->wasChanged('date')) {
            $date = min($return->date->format('Y-m-d'), substr((string) $return->getRawOriginal('date'), 0, 10));
            CalculateWarehouseBalanceFromDate::run($date);
        }
    }

    public function deleting(DeviceReturn $return): void
    {
        if ($return->isForceDeleting() && $return->devices()->exists()) {
            throw ValidationException::withMessages(['return' => 'Возврат с историей устройств нельзя удалить безвозвратно.']);
        }
        $operationKey = 'return-deleted:'.Str::uuid();
        $this->service->revertDeviceStatuses($return, $operationKey);
        $return->device_cancellation_key = $operationKey;
        $return->deleted_relationships = ['payments' => $return->payments()->pluck('id')->all()];
        $return->saveQuietly();
        $return->payments()->each(fn ($payment) => $payment->delete());
    }

    public function restored(DeviceReturn $return): void
    {
        if ($return->device_cancellation_key === null && $return->devices()->exists()) {
            throw ValidationException::withMessages(['return' => 'Нет истории отмены устройств этого возврата.']);
        }
        $this->service->applyDeviceStatuses($return, replace: true);
        $return->payments()->onlyTrashed()->whereKey($return->deleted_relationships['payments'] ?? [])->each(fn ($payment) => $payment->restore());
    }
}
