<?php

namespace Modules\Trade\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Trade\Actions\AllocateCustomerPaymentsFifo;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\OrderService;

class OrderPaymentObserver
{
    protected DebtLedgerService $debtLedgerService;
    protected OrderService $orderService;

    public function __construct()
    {
        $this->debtLedgerService = app(DebtLedgerService::class);
        $this->orderService = app(OrderService::class);
    }

    public function created(OrderPayment $orderPayment): void
    {
        // 1. Cashbox balance yangilash
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        // 2. Customer mavjudmi tekshirish
        $customer_id = $orderPayment->customer_id
            ?? $orderPayment->order?->customer_id;

        if ($customer_id) {
            // HOLAT 1: Customer mavjud
            $this->handleCustomerPayment($orderPayment, $customer_id);
        } elseif ($orderPayment->order_id) {
            // HOLAT 2: Customer yo'q, direct order payment
            $this->handleDirectOrderPayment($orderPayment);
        }
    }

    /**
     * Customer mavjud bo'lgandagi payment
     */
    protected function handleCustomerPayment(OrderPayment $payment, int $customerId): void
    {
        // 1. Debt ledger yaratish
        if ($payment->customer_id) {
            $this->debtLedgerService->createPaymentCredit($payment);
        }

        // 2. FIFO allocation (barcha orderlarni yangilaydi)
        AllocateCustomerPaymentsFifo::run($customerId);
    }

    /**
     * Customer yo'q, direct order payment
     */
    protected function handleDirectOrderPayment(OrderPayment $payment): void
    {
        // Customer'siz order uchun faqat cache'larni yangilash
        if ($payment->order) {
            $this->orderService->updateCachedFields($payment->order);
        }
    }

    public function updated(OrderPayment $orderPayment): void
    {
        // 1. Cashbox balance yangilash
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        // 2. Customer tekshirish
        $customer_id = $orderPayment->customer_id
            ?? $orderPayment->order?->customer_id;

        if ($customer_id) {
            // Customer mavjud - FIFO qayta hisoblash
            AllocateCustomerPaymentsFifo::run($customer_id);
        } elseif ($orderPayment->order) {
            // Customer yo'q - faqat cache'larni yangilash
            $this->orderService->updateCachedFields($orderPayment->order);
        }
    }

    public function deleted(OrderPayment $orderPayment): void
    {
        // 1. Cashbox balance yangilash
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        // 2. Customer tekshirish
        $customer_id = $orderPayment->customer_id
            ?? $orderPayment->order?->customer_id;

        if ($customer_id) {
            // Customer mavjud - allocation'larni o'chirish va FIFO qayta hisoblash
            PaymentAllocation::where('payment_id', $orderPayment->id)->delete();
            AllocateCustomerPaymentsFifo::run($customer_id);
        } elseif ($orderPayment->order) {
            // Customer yo'q - faqat cache'larini yangilash
            $this->orderService->updateCachedFields($orderPayment->order);
        }
    }

    public function restored(OrderPayment $orderPayment): void
    {
        // deleted bilan bir xil logic
        $this->created($orderPayment);
    }

    public function forceDeleted(OrderPayment $orderPayment): void
    {
        // Hard delete - allocation'lar ham o'chiriladi (cascade)
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        if ($orderPayment->order) {
            $this->orderService->updateCachedFields($orderPayment->order);
        }
    }

}
