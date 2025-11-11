<?php

namespace Modules\Trade\Services;

use Modules\Trade\Models\OrderPayment;

class PaymentService
{
    /**
     * Payment uchun customer_id ni olish
     * Avval payment'dan, keyin order'dan olishga harakat qiladi
     *
     * @param OrderPayment $payment
     * @return int|null
     */
    public function getCustomerId(OrderPayment $payment): ?int
    {
        // Avval payment'dan customer_id ni olish
        $customerId = $payment->customer_id;

        // Agar payment'da yo'q bo'lsa, order'dan olish
        if (!$customerId && $payment->order) {
            $customerId = $payment->order->customer_id;
        }

        return $customerId;
    }

    /**
     * Payment'da customer mavjudligini tekshirish
     *
     * @param OrderPayment $payment
     * @return bool
     */
    public function hasCustomer(OrderPayment $payment): bool
    {
        return $this->getCustomerId($payment) !== null;
    }
}