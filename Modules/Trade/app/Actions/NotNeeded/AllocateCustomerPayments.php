<?php

namespace Modules\Trade\Actions\NotNeeded;

use Illuminate\Console\Command;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Customer;
use Modules\Trade\Services\OrderService;
use Modules\Trade\Services\PaymentAllocationService;

class AllocateCustomerPayments
{
    use AsAction;

    public function __construct(
        protected PaymentAllocationService $paymentAllocationService,
        protected OrderService $orderService
    ) {
    }

    /**
     * Handle allocation for a single customer
     */
    public function handle(int $customerId): void
    {
        // Step 1: Recalculate all allocations using FIFO
        $this->paymentAllocationService->recalculateCustomerAllocations($customerId);

        // Step 2: Update cached fields for all customer orders
        $this->orderService->recalculateAllOrders($customerId);
    }

    public string $commandSignature = 'trade:allocate-customer-payments {customerId? : The customer ID}';

    public string $commandDescription = 'Recalculate order debts by allocating customer payments FIFO to earliest orders for a customer or all customers';

    public function asCommand(Command $command): void
    {
        $customerId = (int) $command->argument('customerId');

        if ($customerId) {
            $command->info("Allocating payments for customer #{$customerId}...");
            $this->handle($customerId);
        } else {
            $command->info('Allocating payments for all customers...');

            foreach (Customer::pluck('id') as $customerId) {
                $command->info("Allocating payments for customer #{$customerId}...");
                $this->handle($customerId);
            }
        }

        $command->info('✓ Payment allocation completed successfully');
    }
}
