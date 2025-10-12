<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Actions\RecalculateCustomerPayments;
use Modules\Trade\Models\DebtLedger;

class DebtLedgerObserver
{
    public function __construct(
        protected RecalculateCustomerPayments $recalculateCustomerPayments
    )
    {
    }

    /**
     * Handle the DebtLedger "created" event.
     */
    public function created(DebtLedger $debtLedger): void
    {
        $this->recalculateBalance($debtLedger);
    }

    /**
     * Handle the DebtLedger "updated" event.
     */
    public function updated(DebtLedger $debtLedger): void
    {
        $this->recalculateBalance($debtLedger);
    }

    /**
     * Handle the DebtLedger "deleted" event.
     */
    public function deleted(DebtLedger $debtLedger): void
    {
        $this->recalculateBalance($debtLedger);
    }

    /**
     * Handle the DebtLedger "restored" event.
     */
    public function restored(DebtLedger $debtLedger): void
    {
        $this->recalculateBalance($debtLedger);
    }

    /**
     * Recalculate customer balance for the affected customer and currency
     */
    protected function recalculateBalance(DebtLedger $debtLedger): void
    {
        if ($debtLedger->is_opening_balance) {
            $this->recalculateCustomerPayments->handle($debtLedger->customer_id);
        }
    }
}
