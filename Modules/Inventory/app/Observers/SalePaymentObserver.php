<?php

namespace Modules\Inventory\Observers;

use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\SalePayment;

class SalePaymentObserver
{
    public function created(SalePayment $salePayment): void
    {

    }

    public function updated(SalePayment $salePayment): void
    {
        CalculateWarehouseBalanceFromDate::run($salePayment->date);
    }

    public function deleted(SalePayment $salePayment): void
    {
        CalculateWarehouseBalanceFromDate::run($salePayment->date);
    }

    public function restored(SalePayment $salePayment): void
    {
        CalculateWarehouseBalanceFromDate::run($salePayment->date);
    }

    public function forceDeleted(SalePayment $salePayment): void
    {
        CalculateWarehouseBalanceFromDate::run($salePayment->date);
    }
}
