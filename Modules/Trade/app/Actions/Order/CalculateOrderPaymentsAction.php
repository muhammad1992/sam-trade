<?php

namespace Modules\Trade\Actions\Order;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Events\Order\OrderCreated;
use Modules\Trade\Events\Order\OrderRestored;
use Modules\Trade\Events\Order\OrderUpdated;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\OrderService;

class CalculateOrderPaymentsAction
{
    use AsAction;

    public function __construct(protected OrderService $service)
    {

    }

    public function handle(Order $order)
    {
        $order->paid_amount = $this->service->calculatePaidAmount($order);
        $order->remaining_amount = $this->service->calculateRemainingAmount($order);
        $order->payment_status = $this->service->determinePaymentStatus($order);

        $order->saveQuietly();
    }

    public function asListener(OrderCreated|OrderUpdated|OrderRestored $event): void
    {
        $this->handle($event->order);
    }

    /**
     * Subscribe to events
     */
    public function subscribe($events): array
    {
        return [
            OrderCreated::class => 'handleOrderSaved',
            OrderUpdated::class => 'handleOrderSaved',
            OrderRestored::class => 'handleOrderSaved',
        ];
    }
}
