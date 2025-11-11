<?php

namespace Modules\Trade\Services;

use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;

class CustomerService
{
    public function __construct(
        public DebtLedgerService $debtLedgerService
    )
    {
    }

    public function getBalanceByCurrency(Customer $customer, int $currencyId): float
    {
        return $this->debtLedgerService->getLatestBalanceByCurrency($customer->id, $currencyId);
    }

    /**
     * Mijozning umumiy qarzini hisoblash (barcha to'lanmagan orderlar)
     */
    public function getTotalDebt(Customer $customer): float
    {
        return $customer->orders()
            ->where('payment_status', '!=', 'paid')
            ->sum('remaining_amount');
    }

    /**
     * Mijozning barcha valyutalardagi qarzlari
     */
    public function getAllDebts(Customer $customer): array
    {
        return $this->debtLedgerService->getAllBalances($customer->id);
    }

    /**
     * Mijozning aktiv orderlari
     */
    public function getActiveOrders(Customer $customer)
    {
        return $customer->orders()
            ->where('payment_status', '!=', 'paid')
            ->orderBy('date', 'asc')
            ->get();
    }

    /**
     * Mijoz statistikasi
     */
    public function getStatistics(Customer $customer): array
    {
        return [
            'total_orders' => $customer->orders()->count(),
            'paid_orders' => $customer->orders()->where('payment_status', 'paid')->count(),
            'partial_orders' => $customer->orders()->where('payment_status', 'partial')->count(),
            'unpaid_orders' => $customer->orders()->where('payment_status', 'unpaid')->count(),
            'total_debt' => $this->getTotalDebt($customer),
            'total_payments' => $customer->payments()->sum('amount'),
            'last_payment' => $customer->payments()->latest()->first()?->date,
            'last_order' => $customer->orders()->latest()->first()?->date,
        ];
    }

}
