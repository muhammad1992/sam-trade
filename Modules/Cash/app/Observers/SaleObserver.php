<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Models\Sales;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;

class SaleObserver
{
    public function created(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    public function updated(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    public function deleted(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    public function restored(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }

    public function forceDeleted(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date->format('Y-m-d'));
    }
}
