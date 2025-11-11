<?php

namespace Modules\Trade\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\CustomerAccountingService;
use Modules\Trade\Services\OrderService;

class OrderItemObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected CustomerAccountingService $customerAccountingService
    ) {
    }

    /**
     * Handle the OrderItem "created" event.
     */
    public function created(OrderItem $orderItem): void
    {
        $orderItem->load('order');

        if ($orderItem->order) {
            // Update order cached fields
            $this->orderService->updateCachedFields($orderItem->order);

            // Customer accounting'ni qayta hisoblash
            $this->customerAccountingService->handleOrderItemChanged($orderItem);
        }

        $this->handleOrderItemChange($orderItem);
    }

    /**
     * Handle the OrderItem "updated" event.
     */
    public function updated(OrderItem $orderItem): void
    {
        // Same as created
        $this->created($orderItem);
    }

    /**
     * Handle the OrderItem "deleted" event.
     */
    public function deleted(OrderItem $orderItem): void
    {
        $orderItem->load('order');

        if ($orderItem->order) {
            // Update order cached fields
            $this->orderService->updateCachedFields($orderItem->order);

            // Customer accounting'ni qayta hisoblash
            $this->customerAccountingService->handleOrderItemChanged($orderItem);
        }

        $this->handleOrderItemChange($orderItem);
    }

    /**
     * Handle the OrderItem "restored" event.
     */
    public function restored(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem);
    }

    /**
     * Handle the OrderItem "force deleted" event.
     */
    public function forceDeleted(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem);
    }

    protected function handleOrderItemChange(OrderItem $orderItem): void
    {
        if (!$orderItem->order || $orderItem->order->trashed()) {
            return;
        }

        $order = $orderItem->order;

        // Step 3: Recalculate warehouse balance (inventory tracking)
        CalculateWarehouseBalanceFromDate::run($order->date);
    }
}
