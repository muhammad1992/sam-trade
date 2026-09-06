<?php

namespace Modules\Inventory\Observers;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\Receipt;
use Modules\Trade\Models\Device;
use Modules\Trade\Services\DeviceStatusService;

class ReceiptObserver
{
    public function __construct(private readonly DeviceStatusService $deviceStatuses) {}

    public function created(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function deleting(Receipt $receipt): void
    {
        if ($receipt->isForceDeleting() && ($receipt->devices()->exists() || $receipt->statusOperations()->exists())) {
            throw ValidationException::withMessages(['receipt' => 'Приход с историей устройств нельзя удалить безвозвратно.']);
        }

        $receipt->device_cancellation_key = 'receipt_deleted:'.Str::uuid();
        $this->deviceStatuses->cancelSource($receipt, $receipt->activeDeviceIds(), $receipt->device_cancellation_key);
        $receipt->saveQuietly();
    }

    public function updated(Receipt $receipt): void
    {
        $date = min($receipt->date->format('Y-m-d'), substr((string) $receipt->getRawOriginal('date'), 0, 10));
        CalculateWarehouseBalanceFromDate::run($date);
    }

    public function deleted(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function restored(Receipt $receipt): void
    {
        $reason = $receipt->device_cancellation_key;

        if ($reason === null && $receipt->devices()->exists()) {
            throw ValidationException::withMessages(['receipt' => 'История прежнего состояния устройств отсутствует. Требуется проверка старого прихода.']);
        }

        $operations = $receipt->statusOperations()->where('cancellation_reason', $reason)
            ->whereNotNull('cancelled_at')->orderBy('device_id')->latest('id')->get()->unique('device_id');
        $devices = Device::query()->whereIn('id', $operations->pluck('device_id'))->orderBy('id')->lockForUpdate()->get()->keyBy('id');
        $operationKey = 'receipt_restore:'.Str::uuid();

        foreach ($operations as $operation) {
            $device = $devices->get($operation->device_id);

            if (! $device instanceof Device) {
                throw ValidationException::withMessages(['receipt' => 'Устройство из истории прихода не найдено.']);
            }

            $packageId = $operation->after_state['device_package_id'] ?? null;
            $this->deviceStatuses->receive($device, $receipt, $operationKey, $packageId, $packageId !== null);
        }

        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function forceDeleted(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }
}
