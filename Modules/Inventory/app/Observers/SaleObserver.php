<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\Sales;

class SaleObserver
{
    public function created(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function updated(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function deleted(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function restored(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function forceDeleted(Sales $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }
}
