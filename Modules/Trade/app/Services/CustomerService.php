<?php

namespace Modules\Trade\Services;

use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;

class CustomerService
{
    public function __construct(public DebtLedgerService $debtLedgerService)
    {
    }

    public function getBalanceByCurrency(Customer $customer, int $currencyId): float
    {
        return $this->debtLedgerService->getLatestBalanceByCurrency($customer->id, $currencyId);
    }

}
