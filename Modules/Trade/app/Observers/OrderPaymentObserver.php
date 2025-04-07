<?php

namespace Modules\Trade\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Trade\Models\OrderPayment;

class OrderPaymentObserver
{
    public function created(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));
    }

    public function updated(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));
    }

    public function deleted(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));
    }

    public function restored(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));
    }

    public function forceDeleted(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));
    }
}
