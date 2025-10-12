<?php

namespace Modules\Trade\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Customer;
use Modules\Trade\Services\DebtLedgerService;
use Modules\Trade\Services\OrderService;
use Modules\Trade\Services\PaymentAllocationService;

class RecalculateCustomerPayments
{
    use AsAction;

    public function __construct(
        protected DebtLedgerService        $debtLedgerService,
        protected OrderService             $orderService,
        protected PaymentAllocationService $paymentAllocationService,
    )
    {
    }

    /**
     * Recalculate all payment data for a customer
     * - Debt ledgers
     * - Order cached fields
     * - Payment allocations (FIFO)
     */
    public function handle(int $customerId): void
    {
        // 1. Recalculate customer payment allocations (FIFO)
        $this->paymentAllocationService->recalculateCustomerAllocations($customerId);

        // 2. Update cached fields for all customer orders
        $this->orderService->recalculateAllOrders($customerId);

        // 3. Recalculate debt ledger balances
        $this->debtLedgerService->rewriteCustomerAllHistory($customerId);
    }

    /**
     * Console command signature
     */
    public string $commandSignature = 'trade:recalculate-customer-payments {customerId? : The customer ID}';

    /**
     * Console command description
     */
    public string $commandDescription = 'Recalculate all payment data (debt ledgers, order cache, allocations) for a customer or all customers';

    /**
     * Handle console command
     */
    public function asCommand($command): void
    {
        $customerId = (int)$command->argument('customerId');

        if ($customerId) {
            $command->info("Recalculating payment data for customer #{$customerId}...");
            $this->handle($customerId);
        } else {
            $command->info('Recalculating payment data for all customers...');

            foreach (Customer::pluck('id') as $customerId) {
                $command->info("Recalculating payment data for customer #{$customerId}...");
                $this->handle($customerId);
            }
        }

        $command->info('✓ Payment data recalculated successfully');
    }
}
