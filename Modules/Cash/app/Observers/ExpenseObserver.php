<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceForCashbox;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\Income;

class ExpenseObserver
{
    public function created(Expense $expense): void
    {
        CalculateCashboxBalanceForCashbox::run($expense->date, $expense->cashbox_id);
    }

    public function updated(Expense $expense): void
    {
        CalculateCashboxBalanceForCashbox::run($expense->date, $expense->cashbox_id);
    }

    public function deleted(Expense $expense): void
    {
        CalculateCashboxBalanceForCashbox::run($expense->date, $expense->cashbox_id);
    }

    public function restored(Expense $expense): void
    {
        CalculateCashboxBalanceForCashbox::run($expense->date, $expense->cashbox_id);
    }

    public function forceDeleted(Expense $expense): void
    {
        CalculateCashboxBalanceForCashbox::run($expense->date, $expense->cashbox_id);
    }
}
