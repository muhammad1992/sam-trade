<?php

namespace Modules\Repair\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Repair\Models\RepairPayment;

class RepairPaymentObserver
{
    public function creating(RepairPayment $repairPayment): void
    {
        $repairPayment->calculateAmountUzs();
    }

    public function created(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceFromDate::run($repairPayment->date->format('Y-m-d'));
    }

    public function updating(RepairPayment $repairPayment): void
    {
        if ($repairPayment->isDirty(['amount', 'currency_id'])) {

            $repairPayment->calculateAmountUzs();
        }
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
