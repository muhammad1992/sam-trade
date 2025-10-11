<?php

namespace Modules\Trade\Services;

use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Order;

class OrderCalculationService
{
    public function __construct(
        public CurrencyRateService $currencyRateService,
        protected OrderService     $orderService
    )
    {
    }

    /**
     * Order'ning barcha hisob-kitoblarini qayta hisoblash
     */
    public function recalculate(Order $order): void
    {
        $order->total_amount = $this->orderService->calculateTotalAmount($order);
        $order->paid_amount = $this->orderService->calculatePaidAmount($order);
        $order->remaining_amount = $this->orderService->calculateRemainingAmount($order);
        $order->payment_status = $this->orderService->determinePaymentStatus($order);

        $order->saveQuietly();
    }


}
