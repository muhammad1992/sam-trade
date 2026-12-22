<?php

namespace Modules\Inventory\Observers;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\OutFlow;
use Modules\Trade\Services\DeviceStatusService;

class OutFlowObserver
{
    public function __construct(private readonly DeviceStatusService $deviceStatuses) {}

    /**
     * Devices return to the status they had before the write-off.
     */
    public function deleting(OutFlow $outFlow): void
    {
        $this->deviceStatuses->cancelSource($outFlow, reason: 'writeoff-deleted:'.Str::uuid());
    }

    public function restoring(OutFlow $outFlow): void
    {
        if ($outFlow->devices()->exists()) {
            throw ValidationException::withMessages(['outflow' => 'Списание с заводскими номерами нельзя восстановить. Создайте новое списание.']);
        }
    }

    public function created(OutFlow $outFlow): void
    {
        CalculateWarehouseBalanceFromDate::run($outFlow->date->format('Y-m-d'));
    }

    public function updated(OutFlow $outFlow): void
    {
        $date = min($outFlow->date->format('Y-m-d'), substr((string) $outFlow->getRawOriginal('date'), 0, 10));
        CalculateWarehouseBalanceFromDate::run($date);
    }

    public function deleted(OutFlow $outFlow): void
    {
        CalculateWarehouseBalanceFromDate::run($outFlow->date->format('Y-m-d'));
    }

    public function restored(OutFlow $outFlow): void
    {
        CalculateWarehouseBalanceFromDate::run($outFlow->date->format('Y-m-d'));
    }

    public function forceDeleted(OutFlow $outFlow): void
    {
        CalculateWarehouseBalanceFromDate::run($outFlow->date->format('Y-m-d'));
    }
}
