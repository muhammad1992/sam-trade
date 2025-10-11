<?php

namespace Modules\Trade\Actions;

use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\OrderService;
use Modules\Trade\Services\PaymentAllocationService;

class AllocateCustomerPaymentsFifo
{
    use AsAction;

    public function __construct(
        protected PaymentAllocationService $paymentAllocationService,
        protected OrderService $orderService
    ) {
    }

    /**
     * Handle allocation.
     * If $customerId is null, process all customers that have orders.
     */
    public function handle(?int $customerId = null): void
    {
        if ($customerId) {
            $this->processCustomer($customerId);
            return;
        }

        // Process all customers with existing (non-deleted) orders
        $customerIds = Order::query()
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id');

        foreach ($customerIds as $cid) {
            $this->processCustomer((int) $cid);
        }
    }

    /**
     * Process a single customer using PaymentAllocationService
     */
    protected function processCustomer(int $customerId): void
    {
        // Step 1: Recalculate all allocations using FIFO
        $this->paymentAllocationService->recalculateCustomerAllocations($customerId);

        // Step 2: Update cached fields for all customer orders
        $orders = Order::where('customer_id', $customerId)
            ->get();

        foreach ($orders as $order) {
            $this->orderService->updateCachedFields($order);
        }
    }

    public string $commandSignature = 'trade:allocate-customer-payments-fifo {customer_id? : Customer ID. If omitted, all customers will be processed}';

    public string $commandDescription = 'Recalculate order debts by allocating customer payments FIFO to earliest orders';

    public function asCommand(Command $command): void
    {
        $customerId = $command->argument('customer_id');
        $customerId = $customerId !== null ? (int) $customerId : null;
        $this->handle($customerId);

        if ($customerId) {
            $command->info("FIFO allocation completed for customer #{$customerId}.");
        } else {
            $command->info('FIFO allocation completed for all customers.');
        }
    }
}
