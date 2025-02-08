<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\Sale;

class SaleObserver
{
    public function created(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function updated(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function deleted(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function restored(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }

    public function forceDeleted(Sale $sale): void
    {
        CalculateWarehouseBalanceFromDate::run($sale->date);
    }
}
