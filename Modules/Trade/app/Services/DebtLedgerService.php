<?php

namespace Modules\Trade\Services;

use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;

class DebtLedgerService
{
    /**
     * Order uchun debit ledger yaratish
     */
    public function createOrderDebit(Order $order): ?DebtLedger
    {
        // Guard clauses
        if (!$order->customer_id || $order->total_amount <= 0) {
            return null;
        }

        $previousBalance = $this->getPreviousBalance(
            $order->customer_id,
            $order->currency_id
        );

        return DebtLedger::create([
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
            'date' => $order->date,
            'type' => 'debit',
            'amount' => $order->total_amount,
            'balance' => $previousBalance + $order->total_amount,
            'currency_id' => $order->currency_id,
            'description' => "Savdo #{$order->id}"
        ]);
    }

    /**
     * Payment uchun credit ledger yaratish
     */
    public function createPaymentCredit(OrderPayment $payment): ?DebtLedger
    {
        // Guard clause
        if (!$payment->customer_id) {
            return null;
        }

        $previousBalance = $this->getPreviousBalance(
            $payment->customer_id,
            $payment->currency_id
        );

        return DebtLedger::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'date' => $payment->date,
            'type' => 'credit',
            'amount' => $payment->amount,
            'balance' => $previousBalance - $payment->amount,
            'currency_id' => $payment->currency_id,
            'description' => "To'lov #{$payment->id}"
        ]);
    }

    public function getLatestBalanceByCurrency(int $customerId, int $currencyId): float
    {
        $ledger = DebtLedger::where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->latest('date')
            ->latest(DebtLedger::CREATED_AT)
            ->latest('id')
            ->first();

        return $ledger ? $ledger->balance : 0;
    }

    /**
     * Oldingi balansni olish
     */
    private function getPreviousBalance(int $customerId, int $currencyId): float
    {
        return $this->getLatestBalanceByCurrency($customerId, $currencyId);
    }
}
