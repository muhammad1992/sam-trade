<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\OutFlow;

class OutFlowObserver
{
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
