<?php

namespace Modules\Trade\Actions;

use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Customer;
use Modules\Trade\Services\CustomerAccountingService;

class RecalculateCustomerPayments
{
    use AsAction;

    public function __construct(
        protected CustomerAccountingService $customerAccountingService,
    )
    {
    }

    /**
     * Recalculate all payment data for a customer
     * - Payment allocations (FIFO) and order cached fields
     * - Debt ledger balances
     * - Opening balances
     */
    public function handle(int $customerId): void
    {
        // CustomerAccountingService orqali mijozning barcha accounting'ini qayta hisoblash
        // null fromDate barcha tarixni qayta hisoblaydi
        $this->customerAccountingService->recalculateCustomerAccountingFromDate($customerId, null);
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
