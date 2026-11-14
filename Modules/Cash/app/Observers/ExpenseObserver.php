<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Models\Expense;

class ExpenseObserver
{
    public function created(Expense $expense): void
    {
        CalculateCashboxBalanceFromDate::run($expense->date->format('Y-m-d'));
    }

    public function updated(Expense $expense): void
    {
        $date = min($expense->date->format('Y-m-d'), substr((string) $expense->getRawOriginal('date'), 0, 10));
        CalculateCashboxBalanceFromDate::run($date);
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
