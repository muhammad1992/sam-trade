<?php

namespace Modules\Inventory\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Inventory\Models\SalePayment;

class SalePaymentObserver
{
    public function created(SalePayment $salePayment): void
    {
        CalculateCashboxBalanceFromDate::run($salePayment->date->format('Y-m-d'));
    }

    public function updated(SalePayment $salePayment): void
    {
        CalculateCashboxBalanceFromDate::run($salePayment->date->format('Y-m-d'));
    }

    public function deleted(SalePayment $salePayment): void
    {
        CalculateCashboxBalanceFromDate::run($salePayment->date->format('Y-m-d'));
    }

    public function restored(SalePayment $salePayment): void
    {
        CalculateCashboxBalanceFromDate::run($salePayment->date->format('Y-m-d'));
    }

    public function forceDeleted(SalePayment $salePayment): void
    {
        CalculateCashboxBalanceFromDate::run($salePayment->date->format('Y-m-d'));
    }
}
