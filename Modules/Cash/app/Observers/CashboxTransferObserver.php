<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Models\CashboxTransfer;

class CashboxTransferObserver
{
    public function created(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceFromDate::run($cashboxTransfer->date->format('Y-m-d'));
    }

    public function updated(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceFromDate::run($cashboxTransfer->date->format('Y-m-d'));
    }

    public function deleted(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceFromDate::run($cashboxTransfer->date->format('Y-m-d'));
    }

    public function restored(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceFromDate::run($cashboxTransfer->date->format('Y-m-d'));
    }

    public function forceDeleted(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceFromDate::run($cashboxTransfer->date->format('Y-m-d'));
    }
}
