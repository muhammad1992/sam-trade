<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Models\OrderItem;

class OrderItemObserver
{
    public function created(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
    }

    public function updated(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
    }

    public function deleted(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
    }

    public function restored(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
    }

    public function forceDeleted(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
    }

    private function updateOrderDebt(OrderItem $orderItem): void
    {
        if ($orderItem->order) {
            $orderItem->order->calculateDebt();
        }
    }
}
