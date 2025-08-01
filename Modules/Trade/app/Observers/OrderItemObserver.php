<?php

namespace Modules\Trade\Observers;

use Carbon\Carbon;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Models\OrderItem;

class OrderItemObserver
{
    public function created(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function updated(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function deleted(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function restored(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function forceDeleted(OrderItem $orderItem): void
    {
        $this->updateOrderDebt($orderItem);

        if (!$orderItem->order->trashed()) {
            $this->recalculateWarehouseBalance($orderItem->order->date);
        }
    }

    private function updateOrderDebt(OrderItem $orderItem): void
    {
        if (!$orderItem->order->trashed()) {
            $orderItem->order->calculateDebt();
        }
    }

    private function recalculateWarehouseBalance(string|Carbon $date): void
    {
        CalculateWarehouseBalanceFromDate::run($date);
    }
}
