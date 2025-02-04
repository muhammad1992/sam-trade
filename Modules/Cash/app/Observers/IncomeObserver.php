<?php

namespace Modules\Cash\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceForCashbox;
use Modules\Cash\Models\Income;

class IncomeObserver
{
    public function created(Income $income): void
    {
        CalculateCashboxBalanceForCashbox::run($income->date, $income->cashbox_id);
    }

    public function updated(Income $income): void
    {
        CalculateCashboxBalanceForCashbox::run($income->date, $income->cashbox_id);
    }

    public function deleted(Income $income): void
    {
        CalculateCashboxBalanceForCashbox::run($income->date, $income->cashbox_id);
    }

    public function restored(Income $income): void
    {
        CalculateCashboxBalanceForCashbox::run($income->date, $income->cashbox_id);
    }

    public function forceDeleted(Income $income): void
    {
        CalculateCashboxBalanceForCashbox::run($income->date, $income->cashbox_id);
    }
}
