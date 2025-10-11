<?php

namespace Modules\Trade\Observers;

use Carbon\Carbon;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Actions\AllocateCustomerPaymentsFifo;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Services\OrderService;

class OrderItemObserver
{
    protected OrderService $orderService;

    public function __construct()
    {
        $this->orderService = app(OrderService::class);
    }

    public function created(OrderItem $orderItem): void
    {
        if ($orderItem->order?->customer_id) {
            $this->reallocateCustomer($orderItem);
        } else {
            $this->updateOrderDebt($orderItem);
        }
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function updated(OrderItem $orderItem): void
    {
        if ($orderItem->order?->customer_id) {
            $this->reallocateCustomer($orderItem);
        } else {
            $this->updateOrderDebt($orderItem);
        }
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function deleted(OrderItem $orderItem): void
    {
        if ($orderItem->order?->customer_id) {
            $this->reallocateCustomer($orderItem);
        } else {
            $this->updateOrderDebt($orderItem);
        }
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function restored(OrderItem $orderItem): void
    {
        if ($orderItem->order?->customer_id) {
            $this->reallocateCustomer($orderItem);
        } else {
            $this->updateOrderDebt($orderItem);
        }
        $this->recalculateWarehouseBalance($orderItem->order->date);
    }

    public function forceDeleted(OrderItem $orderItem): void
    {
        if ($orderItem->order?->customer_id) {
            $this->reallocateCustomer($orderItem);
        } else {
            $this->updateOrderDebt($orderItem);
        }

        if (!$orderItem->order->trashed()) {
            $this->recalculateWarehouseBalance($orderItem->order->date);
        }
    }

    private function updateOrderDebt(OrderItem $orderItem): void
    {
        if (!$orderItem->order->trashed()) {
            $this->orderService->calculateDebt($orderItem->order);
        }
    }

    private function reallocateCustomer(OrderItem $orderItem): void
    {
        $customerId = $orderItem->order?->customer_id;
        if ($customerId) {
            AllocateCustomerPaymentsFifo::run($customerId);
        }
    }

    private function recalculateWarehouseBalance(string|Carbon $date): void
    {
        CalculateWarehouseBalanceFromDate::run($date);
    }
}
