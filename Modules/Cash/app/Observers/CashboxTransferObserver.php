<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceForCashbox;
use Modules\Cash\Models\CashboxTransfer;

class CashboxTransferObserver
{
    public function created(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceForCashbox::run($cashboxTransfer->date, $cashboxTransfer->from_cashbox_id);
    }

    public function updated(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceForCashbox::run($cashboxTransfer->date, $cashboxTransfer->from_cashbox_id);
    }

    public function deleted(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceForCashbox::run($cashboxTransfer->date, $cashboxTransfer->from_cashbox_id);
    }

    public function restored(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceForCashbox::run($cashboxTransfer->date, $cashboxTransfer->from_cashbox_id);
    }

    public function forceDeleted(CashboxTransfer $cashboxTransfer): void
    {
        CalculateCashboxBalanceForCashbox::run($cashboxTransfer->date, $cashboxTransfer->from_cashbox_id);
    }
}
