<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;

class OutFlowObserver
{
    public function created(OutFlow $outFlow): void
    {
        CalculateWarehouseBalanceFromDate::run($outFlow->date->format('Y-m-d'));
    }

    public function updated(OutFlow $outFlow): void
    {
        CalculateWarehouseBalanceFromDate::run($outFlow->date->format('Y-m-d'));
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
