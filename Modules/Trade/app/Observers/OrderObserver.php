<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Models\Order;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\OrderService;
use Modules\Trade\Services\PaymentAllocationService;

class OrderObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected PaymentAllocationService $paymentAllocationService,
        protected DebtLedgerService $debtLedgerService
    ) {
    }

    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        // Step 1: Initialize cached fields
        $this->orderService->updateCachedFields($order);

        // Step 2: If customer exists, create debt ledger entry
        if ($order->customer_id) {
            $this->debtLedgerService->createOrderDebit($order);
        }
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        $this->handleOrderUpdate($order);
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        // Step 1: If customer exists, delete related debt ledger entries
        if ($order->customer_id) {
//            $this->debtLedgerService->deleteOrderDebits($order->id);

            // Step 2: Recalculate payment allocations (FIFO)
            $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);

            // Step 3: Recalculate customer balance
            $this->debtLedgerService->rewriteCustomerAllHistory($order->customer_id);
        }
    }

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void
    {
        // Step 1: Restore cached fields
        $this->orderService->updateCachedFields($order);

        // Step 2: If customer exists, restore debt ledger
        if ($order->customer_id) {
//            $this->debtLedgerService->createOrderDebit($order);

            // Step 3: Recalculate payment allocations (FIFO)
            $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);

            // Step 4: Recalculate customer balance
            $this->debtLedgerService->rewriteCustomerAllHistory($order->customer_id);
        }

        // Step 5: Update cached fields again after allocations
        $this->orderService->updateCachedFields($order);
    }

    /**
     * Handle the Order "force deleted" event.
     */
    public function forceDeleted(Order $order): void
    {
        // Hard delete - same as soft delete but permanent
        if ($order->customer_id) {
//            $this->debtLedgerService->deleteOrderDebits($order->id);
            $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);
            $this->debtLedgerService->rewriteCustomerAllHistory($order->customer_id);
        }
    }

    /**
     * Common handler for order updates
     *
     * Service call chain:
     * 1. Update order cached fields
     * 2. Handle customer change if needed
     * 3. Update debt ledger
     * 4. Recalculate allocations
     * 5. Final cache update
     */
    protected function handleOrderUpdate(Order $order): void
    {
        $oldCustomerId = $order->getOriginal('customer_id');
        $newCustomerId = $order->customer_id;

        // Step 1: Update cached fields first
        $this->orderService->updateCachedFields($order);

        // Step 2: Handle customer change
        if ($oldCustomerId != $newCustomerId) {
            // Remove from old customer
            if ($oldCustomerId) {
//                $this->debtLedgerService->deleteOrderDebits($order->id);
                $this->paymentAllocationService->recalculateCustomerAllocations($oldCustomerId);
                $this->debtLedgerService->rewriteCustomerAllHistory($oldCustomerId);
            }

            // Add to new customer
            if ($newCustomerId) {
//                $this->debtLedgerService->createOrderDebit($order);
                $this->paymentAllocationService->recalculateCustomerAllocations($newCustomerId);
                $this->debtLedgerService->rewriteCustomerAllHistory($newCustomerId);
            }
        } else if ($newCustomerId) {
            // Customer didn't change but order data changed (date, discount, etc.)
            // Step 3: Update debt ledger if discount or date changed
            // This is important for proper debt calculation when discount changes
            if ($order->isDirty(['date', 'discount', 'currency_id'])) {
                $this->debtLedgerService->updateOrderDebit($order);
            }

            // Step 4: Recalculate allocations (order date or discount might have changed)
            // When discount changes, payments need to be redistributed
            $this->paymentAllocationService->recalculateCustomerAllocations($newCustomerId);

            // Step 5: Recalculate customer balance
            $this->debtLedgerService->rewriteCustomerAllHistory($newCustomerId);
        }
    }
}
