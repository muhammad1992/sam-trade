<?php

namespace Modules\Trade\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\OrderService;
use Modules\Trade\Services\PaymentAllocationService;

class OrderPaymentObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected PaymentAllocationService $paymentAllocationService,
        protected DebtLedgerService $debtLedgerService
    ) {
    }

    /**
     * Handle the OrderPayment "creating" event.
     * This runs before the payment is saved to database.
     */
    public function creating(OrderPayment $orderPayment): void
    {
        // If payment doesn't have customer_id but has order_id, get customer from order
        if (!$orderPayment->customer_id && $orderPayment->order_id) {
            $order = Order::find($orderPayment->order_id);
            if ($order && $order->customer_id) {
                $orderPayment->customer_id = $order->customer_id;
            }
        }
    }

    /**
     * Handle the OrderPayment "created" event.
     */
    public function created(OrderPayment $orderPayment): void
    {
        // Step 1: Update cashbox balance
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        // Step 2: Determine customer
        $customerId = $this->getCustomerId($orderPayment);

        if ($customerId) {
            // Customer exists - use allocation system
            $this->handleCustomerPayment($orderPayment, $customerId, 'created');
        } elseif ($orderPayment->order) {
            // No customer - direct order payment
            $this->handleDirectPayment($orderPayment);
        }
    }

    /**
     * Handle the OrderPayment "updated" event.
     */
    public function updated(OrderPayment $orderPayment): void
    {
        // Step 1: Update cashbox balance
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        // Step 2: Determine customer
        $customerId = $this->getCustomerId($orderPayment);
        $oldCustomerId = $this->getCustomerId($orderPayment, true);

        // Step 3: Handle customer change
        if ($oldCustomerId != $customerId) {
            // Remove from old customer
            if ($oldCustomerId) {
                $this->paymentAllocationService->deletePaymentAllocations($orderPayment->id);
                $this->handleCustomerPayment($orderPayment, $oldCustomerId, 'removed');
            }

            // Add to new customer
            if ($customerId) {
                $this->handleCustomerPayment($orderPayment, $customerId, 'updated');
            } elseif ($orderPayment->order) {
                $this->handleDirectPayment($orderPayment);
            }
        } else if ($customerId) {
            // Same customer, payment details changed
            $this->handleCustomerPayment($orderPayment, $customerId, 'updated');
        } elseif ($orderPayment->order) {
            // No customer, update direct payment
            $this->handleDirectPayment($orderPayment);
        }
    }

    /**
     * Handle the OrderPayment "deleted" event.
     */
    public function deleted(OrderPayment $orderPayment): void
    {
        // Step 1: Update cashbox balance
        CalculateCashboxBalanceFromDate::run($orderPayment->date->format('Y-m-d'));

        // Step 2: Determine customer
        $customerId = $this->getCustomerId($orderPayment);

        if ($customerId) {
            // Customer exists - remove allocations and recalculate
            $this->paymentAllocationService->deletePaymentAllocations($orderPayment->id);
            $this->handleCustomerPayment($orderPayment, $customerId, 'deleted');
        } elseif ($orderPayment->order) {
            // No customer - update order cache
            $this->orderService->updateCachedFields($orderPayment->order);
        }
    }

    /**
     * Handle the OrderPayment "restored" event.
     */
    public function restored(OrderPayment $orderPayment): void
    {
        // Same as created
        $this->created($orderPayment);
    }

    /**
     * Handle the OrderPayment "force deleted" event.
     */
    public function forceDeleted(OrderPayment $orderPayment): void
    {
        // Same as deleted but permanent
        $this->deleted($orderPayment);
    }

    /**
     * Handle payment for customer with allocation system
     *
     * Service call chain:
     * 1. Create/update/delete debt ledger entry
     * 2. Recalculate payment allocations (FIFO)
     * 3. Recalculate customer balance in debt ledger
     * 4. Update all affected orders' cached fields
     */
    protected function handleCustomerPayment(OrderPayment $payment, int $customerId, string $event): void
    {
//        // Step 1: Handle debt ledger
//        if ($event === 'created') {
//            // Create payment credit in debt ledger
//            if ($payment->customer_id) {
//                $this->debtLedgerService->createPaymentCredit($payment);
//            }
//        } elseif ($event === 'deleted' || $event === 'removed') {
//            // Remove payment from debt ledger
//            $this->debtLedgerService->deletePaymentCredits($payment->id);
//        } elseif ($event === 'updated') {
//            // Update payment in debt ledger
//            if ($payment->customer_id) {
//                $this->debtLedgerService->updatePaymentCredit($payment);
//            }
//        }

        // Step 2: Recalculate all payment allocations for customer (FIFO)
        $this->paymentAllocationService->recalculateCustomerAllocations($customerId);

        // Step 3: Recalculate customer balance in debt ledger
        $this->debtLedgerService->rewriteCustomerAllHistory($customerId);

        // Step 4: Update all customer orders' cached fields
        $this->updateCustomerOrders($customerId);
    }

    /**
     * Handle direct payment (no customer, no allocation)
     */
    protected function handleDirectPayment(OrderPayment $payment): void
    {
        if ($payment->order) {
            // Simply update order's cached fields
            // No allocation needed, payment is directly linked to order
            $this->orderService->updateCachedFields($payment->order);
        }
    }

    /**
     * Get customer ID from payment or order
     */
    protected function getCustomerId(OrderPayment $payment, bool $original = false): ?int
    {
        if ($original) {
            // Get original values before update
            $customerId = $payment->getOriginal('customer_id');
            if (!$customerId && $payment->order) {
                $customerId = $payment->order->getOriginal('customer_id');
            }
        } else {
            // Get current values
            $customerId = $payment->customer_id;
            if (!$customerId && $payment->order) {
                $customerId = $payment->order->customer_id;
            }
        }

        return $customerId;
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
