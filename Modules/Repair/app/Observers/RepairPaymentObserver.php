<?php

namespace Modules\Repair\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceForCashbox;
use Modules\Repair\Models\RepairPayment;

class RepairPaymentObserver
{
    public function created(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceForCashbox::run($repairPayment->date, $repairPayment->cashbox_id);
    }

    public function updated(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceForCashbox::run($repairPayment->date, $repairPayment->cashbox_id);
    }

    public function deleted(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceForCashbox::run($repairPayment->date, $repairPayment->cashbox_id);
    }

    public function restored(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceForCashbox::run($repairPayment->date, $repairPayment->cashbox_id);
    }

    public function forceDeleted(RepairPayment $repairPayment): void
    {
        CalculateCashboxBalanceForCashbox::run($repairPayment->date, $repairPayment->cashbox_id);
    }
}
