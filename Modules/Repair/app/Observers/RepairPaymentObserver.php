<?php

namespace Modules\Repair\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Repair\Models\RepairPayment;

class RepairPaymentObserver
{
    public function created(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceFromDate::run($repairPayment->date->format('Y-m-d'));
    }

    public function updated(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceFromDate::run($repairPayment->date->format('Y-m-d'));
    }

    public function deleted(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceFromDate::run($repairPayment->date->format('Y-m-d'));
    }

    public function restored(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceFromDate::run($repairPayment->date->format('Y-m-d'));
    }

    public function forceDeleted(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceFromDate::run($repairPayment->date->format('Y-m-d'));
    }
}
