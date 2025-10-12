<?php

namespace Modules\Trade\Observers;

use Carbon\Carbon;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\OrderService;
use Modules\Trade\Services\PaymentAllocationService;

class OrderItemObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected PaymentAllocationService $paymentAllocationService,
        protected DebtLedgerService $debtLedgerService
    ) {
    }

    /**
     * Handle the OrderItem "created" event.
     */
    public function created(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem, 'created');
    }

    /**
     * Handle the OrderItem "updated" event.
     */
    public function updated(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem, 'updated');
    }

    /**
     * Handle the OrderItem "deleted" event.
     */
    public function deleted(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem, 'deleted');
    }

    /**
     * Handle the OrderItem "restored" event.
     */
    public function restored(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem, 'restored');
    }

    /**
     * Handle the OrderItem "force deleted" event.
     */
    public function forceDeleted(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem, 'forceDeleted');
    }

    /**
     * Common handler for order item changes
     *
     * Service call chain:
     * 1. Update order cached fields (total_amount, etc.)
     * 2. If customer exists: Recalculate payment allocations (FIFO)
     * 3. If customer exists: Update debt ledger
     * 4. Recalculate warehouse balance
     */
    protected function handleOrderItemChange(OrderItem $orderItem, string $event): void
    {
        if (!$orderItem->order || $orderItem->order->trashed()) {
            return;
        }

        $order = $orderItem->order;

        // Step 1: Update order cached fields first (total_amount will change)
        $this->orderService->updateCachedFields($order);

        // Step 2: Handle customer-specific logic
        if ($order->customer_id) {
//            // Step 2.1: Update order debit in debt ledger (total amount changed)
//            $this->debtLedgerService->updateOrderDebit($order);

            // Step 2.2: Recalculate payment allocations (FIFO)
            $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);

            // Step 2.3: Update debt ledger balance
            $this->debtLedgerService->rewriteCustomerAllHistory($order->customer_id);

            // Step 2.4: Update order cached fields again after allocations changed
            $this->orderService->updateCachedFields($order);
        }

        // Step 3: Recalculate warehouse balance (inventory tracking)
        CalculateWarehouseBalanceFromDate::run($order->date);
    }
}
