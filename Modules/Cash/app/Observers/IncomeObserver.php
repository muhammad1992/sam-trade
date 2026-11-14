<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Models\Income;

class IncomeObserver
{
    public function created(Income $income): void
    {
        CalculateCashboxBalanceFromDate::run($income->date->format('Y-m-d'));
    }

    public function updated(Income $income): void
    {
        $date = min($income->date->format('Y-m-d'), substr((string) $income->getRawOriginal('date'), 0, 10));
        CalculateCashboxBalanceFromDate::run($date);
    }

    public function deleted(Income $income): void
    {
        CalculateCashboxBalanceFromDate::run($income->date->format('Y-m-d'));
    }

    public function restored(Income $income): void
    {
        CalculateCashboxBalanceFromDate::run($income->date->format('Y-m-d'));
    }

    public function forceDeleted(Income $income): void
    {
        CalculateCashboxBalanceFromDate::run($income->date->format('Y-m-d'));
    }
}
