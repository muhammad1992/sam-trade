<?php

namespace Modules\Trade\Actions\Order;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\OrderService;

class CalculateOrderTotalsAction
{
    use AsAction;

    public function __construct(protected OrderService $service)
    {

    }

    public function handle(Order $order)
    {
        $order->total_amount = $this->service->calculateTotalAmount($order);
        $order->paid_amount = $this->service->calculatePaidAmount($order);
        $order->remaining_amount = $this->service->calculateRemainingAmount($order);
        $order->payment_status = $this->service->determinePaymentStatus($order);

        $order->saveQuietly();
    }

}
