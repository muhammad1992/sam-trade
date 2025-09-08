<?php

namespace Modules\Trade\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Trade\Actions\AllocateCustomerPaymentsFifo;
use Modules\Trade\Models\OrderPayment;

class OrderPaymentObserver
{
    public function created(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        if ($orderPayment->order?->customer_id) {
            $this->reallocateCustomer($orderPayment);
        } else {
            $this->updateOrderDebt($orderPayment);
        }
    }

    public function updated(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        if ($orderPayment->order?->customer_id) {
            $this->reallocateCustomer($orderPayment);
        } else {
            $this->updateOrderDebt($orderPayment);
        }
    }

    public function deleted(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        if ($orderPayment->order?->customer_id) {
            $this->reallocateCustomer($orderPayment);
        } else {
            $this->updateOrderDebt($orderPayment);
        }
    }

    public function restored(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        if ($orderPayment->order?->customer_id) {
            $this->reallocateCustomer($orderPayment);
        } else {
            $this->updateOrderDebt($orderPayment);
        }
    }

    public function forceDeleted(OrderPayment $orderPayment): void
    {
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        if ($orderPayment->order?->customer_id) {
            $this->reallocateCustomer($orderPayment);
        } else {
            $this->updateOrderDebt($orderPayment);
        }
    }

    private function updateOrderDebt(OrderPayment $orderPayment): void
    {
        if ($orderPayment->order) {
            $orderPayment->order->calculateDebt();
        }
    }

    private function reallocateCustomer(OrderPayment $orderPayment): void
    {
        $customerId = $orderPayment->order?->customer_id;
        if ($customerId) {
            AllocateCustomerPaymentsFifo::run($customerId);
        }
    }
}
