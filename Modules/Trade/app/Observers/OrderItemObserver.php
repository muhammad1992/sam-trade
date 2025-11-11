<?php

namespace Modules\Trade\Observers;

use Carbon\Carbon;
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

            // Warehouse balance recalculation
            if ($orderItem->warehouse_id && $orderItem->product_id) {
                CalculateWarehouseBalanceFromDate::run(
                    $orderItem->warehouse_id,
                    $orderItem->product_id,
                    Carbon::parse($orderItem->order->date)
                );
            }
        }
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

            // Warehouse balance recalculation
            if ($orderItem->warehouse_id && $orderItem->product_id) {
                CalculateWarehouseBalanceFromDate::run(
                    $orderItem->warehouse_id,
                    $orderItem->product_id,
                    Carbon::parse($orderItem->order->date)
                );
            }
        }
    }

    /**
     * Handle the OrderItem "restored" event.
     */
    public function restored(OrderItem $orderItem): void
    {
    }

    /**
     * Handle the OrderItem "force deleted" event.
     */
    public function forceDeleted(OrderItem $orderItem): void
    {
    }
}
