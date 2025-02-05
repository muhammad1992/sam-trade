<?php

namespace Modules\Inventory\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\Receipt;

class ReceiptObserver
{
    public function created(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function updated(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function deleted(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function restored(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }

    public function forceDeleted(Receipt $receipt): void
    {
        CalculateWarehouseBalanceFromDate::run($receipt->date->format('Y-m-d'));
    }
}
