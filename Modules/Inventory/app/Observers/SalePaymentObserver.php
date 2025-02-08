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
        if ($salePayment->currency_id == Currency::USD_ID) {
            $salePayment->amount_uzs *= CurrencyRate::getRate($salePayment->date);
        } else {
            $salePayment->amount_uzs = $salePayment->amount;
        }

//        $salePayment->save();
    }

    public function updated(SalePayment $salePayment): void
    {
        if ($salePayment->currency_id == Currency::USD_ID) {
            $salePayment->amount_uzs = $salePayment->amount * CurrencyRate::getRate($salePayment->date);
        } else {
            $salePayment->amount_uzs = $salePayment->amount;
        }

//        $salePayment->save();
    }
}
