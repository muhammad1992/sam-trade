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
        // Only recalculate when creating an opening balance entry
        if ($debtLedger->is_opening_balance) {
            $this->recalculateBalance($debtLedger);
        }
    }

    /**
     * Handle the DebtLedger "updated" event.
     */
    public function updated(DebtLedger $debtLedger): void
    {
        // Check if is_opening_balance was changed
        $wasOpeningBalance = $debtLedger->getOriginal('is_opening_balance');
        $isOpeningBalance = $debtLedger->is_opening_balance;

        // Recalculate if it's an opening balance OR was an opening balance before update
        if ($isOpeningBalance || $wasOpeningBalance) {
            $this->recalculateBalance($debtLedger);
        }
    }

    /**
     * Handle the DebtLedger "deleted" event.
     */
    public function deleted(DebtLedger $debtLedger): void
    {
        // Always recalculate when deleting an opening balance entry
        if ($debtLedger->is_opening_balance) {
            $this->recalculateBalance($debtLedger);
        }
    }

    /**
     * Handle the DebtLedger "restored" event.
     */
    public function restored(DebtLedger $debtLedger): void
    {
        // Always recalculate when restoring an opening balance entry
        if ($debtLedger->is_opening_balance) {
            $this->recalculateBalance($debtLedger);
        }
    }

    /**
     * Recalculate customer balance for the affected customer and currency
     */
    protected function recalculateBalance(DebtLedger $debtLedger): void
    {
        if (cache()->get('customer_payments_recalculation_lock_for_opening_balance_' . $debtLedger->customer_id, false) === false) {
            $this->recalculateCustomerPayments->handle($debtLedger->customer_id);
        }
    }
}
