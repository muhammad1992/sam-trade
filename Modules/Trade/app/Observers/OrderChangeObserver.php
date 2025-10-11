<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Actions\AllocateCustomerPaymentsFifo;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Services\OrderService;

class OrderChangeObserver
{
    protected OrderService $orderService;

    public function __construct()
    {
        $this->orderService = app(OrderService::class);
    }

    public function created(OrderChange $orderChange): void
    {
        $this->handleOrderChangeUpdate($orderChange);
    }

    public function updated(OrderChange $orderChange): void
    {
        $this->handleOrderChangeUpdate($orderChange);
    }

    public function deleted(OrderChange $orderChange): void
    {
        $this->handleOrderChangeUpdate($orderChange);
    }

    public function restored(OrderChange $orderChange): void
    {
        $this->handleOrderChangeUpdate($orderChange);
    }

    /**
     * Order change o'zgarganda order cache'larini yangilash
     */
    protected function handleOrderChangeUpdate(OrderChange $orderChange): void
    {
        if (!$orderChange->order) {
            return;
        }

        $order = $orderChange->order;

        // Customer mavjudmi tekshirish
        if ($order->customer_id) {
            // Customer mavjud - FIFO qayta hisoblash (barcha orderlar uchun)
            AllocateCustomerPaymentsFifo::run($order->customer_id);
        } else {
            // Customer yo'q - faqat shu order cache'larini yangilash
            $this->orderService->updateCachedFields($order);
        }
    }
}