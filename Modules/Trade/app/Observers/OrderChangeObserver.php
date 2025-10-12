<?php

namespace Modules\Trade\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\OrderService;
use Modules\Trade\Services\PaymentAllocationService;

class OrderChangeObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected PaymentAllocationService $paymentAllocationService,
        protected DebtLedgerService $debtLedgerService
    ) {
    }

    /**
     * Handle the OrderChange "created" event.
     */
    public function created(OrderChange $orderChange): void
    {
        $this->handleOrderChange($orderChange, 'created');
    }

    /**
     * Handle the OrderChange "updated" event.
     */
    public function updated(OrderChange $orderChange): void
    {
        $this->handleOrderChange($orderChange, 'updated');
    }

    /**
     * Handle the OrderChange "deleted" event.
     */
    public function deleted(OrderChange $orderChange): void
    {
        $this->handleOrderChange($orderChange, 'deleted');
    }

    /**
     * Handle the OrderChange "restored" event.
     */
    public function restored(OrderChange $orderChange): void
    {
        $this->handleOrderChange($orderChange, 'restored');
    }

    /**
     * Handle the OrderChange "force deleted" event.
     */
    public function forceDeleted(OrderChange $orderChange): void
    {
        $this->handleOrderChange($orderChange, 'forceDeleted');
    }

    /**
     * Common handler for order changes (refunds)
     *
     * Service call chain:
     * 1. Update cashbox balance
     * 2. Create/update/delete debt ledger entry (if customer)
     * 3. Recalculate payment allocations (FIFO considers changes as deficits)
     * 4. Recalculate customer balance
     * 5. Update order cached fields
     */
    protected function handleOrderChange(OrderChange $orderChange, string $event): void
    {
        if (!$orderChange->order) {
            return;
        }

        $order = $orderChange->order;

        // Step 1: Update cashbox balance (money returned to customer)
        if ($orderChange->date && $orderChange->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($orderChange->date->format('Y-m-d'));
        }

        // Step 2: Handle customer-specific logic
        if ($order->customer_id) {
//            // Step 2.1: Handle debt ledger entry for change (refund)
//            if ($event === 'created') {
//                $this->debtLedgerService->createOrderChangeDebit($orderChange);
//            } elseif ($event === 'updated') {
//                $this->debtLedgerService->updateOrderChangeDebit($orderChange);
//            } elseif ($event === 'deleted' || $event === 'forceDeleted') {
//                $this->debtLedgerService->deleteOrderChangeDebits($orderChange->id);
//            } elseif ($event === 'restored') {
//                $this->debtLedgerService->createOrderChangeDebit($orderChange);
//            }

            // Step 2.2: Recalculate payment allocations
            // Changes are treated as deficits in FIFO algorithm
            $this->paymentAllocationService->recalculateCustomerAllocations($order->customer_id);

            // Step 2.3: Update all customer orders' cached fields
            $this->updateCustomerOrders($order->customer_id);

            // Step 2.4: Recalculate customer balance in debt ledger
            $this->debtLedgerService->rewriteCustomerAllHistory($order->customer_id);
        } else {
            // No customer - just update order's cached fields
            // Changes affect calculatePaidAmount for direct orders
            $this->orderService->updateCachedFields($order);
        }
    }

    /**
     * Update all orders for a customer
     */
    protected function updateCustomerOrders(int $customerId): void
    {
        $orders = Order::where('customer_id', $customerId)
            ->get();

        foreach ($orders as $order) {
            $this->orderService->updateCachedFields($order);
        }
    }
}
