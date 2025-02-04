<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\WarehouseTransfer;

class WarehouseTransferObserver
{
    public function created(WarehouseTransfer $warehouseTransfer): void
    {
        CalculateWarehouseBalanceFromDate::run($warehouseTransfer->date->format('Y-m-d'));
    }

    public function updated(WarehouseTransfer $warehouseTransfer): void
    {
        CalculateWarehouseBalanceFromDate::run($warehouseTransfer->date->format('Y-m-d'));
    }

    public function deleted(WarehouseTransfer $warehouseTransfer): void
    {
        CalculateWarehouseBalanceFromDate::run($warehouseTransfer->date->format('Y-m-d'));
    }

    public function restored(WarehouseTransfer $warehouseTransfer): void
    {
        CalculateWarehouseBalanceFromDate::run($warehouseTransfer->date->format('Y-m-d'));
    }

    public function forceDeleted(WarehouseTransfer $warehouseTransfer): void
    {
        CalculateWarehouseBalanceFromDate::run($warehouseTransfer->date->format('Y-m-d'));
    }
}
