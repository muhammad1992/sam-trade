<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\Income;

class ExpenseObserver
{
    public function created(Expense $expense): void
    {
        CalculateCashboxBalanceFromDate::run($expense->date->format('Y-m-d'));
    }

    public function updated(Expense $expense): void
    {
        CalculateCashboxBalanceFromDate::run($expense->date->format('Y-m-d'));
    }

    public function deleted(Expense $expense): void
    {
        CalculateCashboxBalanceFromDate::run($expense->date->format('Y-m-d'));
    }

    public function restored(Expense $expense): void
    {
        CalculateCashboxBalanceFromDate::run($expense->date->format('Y-m-d'));
    }

    public function forceDeleted(Expense $expense): void
    {
        CalculateCashboxBalanceFromDate::run($expense->date->format('Y-m-d'));
    }
}
