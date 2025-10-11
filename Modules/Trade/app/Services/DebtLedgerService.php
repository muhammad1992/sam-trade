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

        // Calculate actual debt amount (with discount)
        $debtAmount = $order->total_amount - ($order->discount ?? 0);

        // Don't create ledger entry if debt is zero or negative
        if ($debtAmount <= 0) {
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
            'amount' => $debtAmount,  // Amount after discount
            'balance' => $previousBalance + $debtAmount,  // Balance with discounted amount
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
     * Opening balance yaratish
     */
    public function createOpeningBalance(
        int $customerId,
        float $amount,
        int $currencyId,
        string $date,
        ?string $description = null
    ): DebtLedger {
        return DebtLedger::create([
            'customer_id' => $customerId,
            'date' => $date,
            'type' => $amount > 0 ? 'debit' : 'credit',
            'amount' => abs($amount),
            'balance' => $amount,
            'currency_id' => $currencyId,
            'description' => $description ?? 'Opening balance',
            'is_opening_balance' => true,
            'reference_type' => 'opening',
            'order_id' => null,
            'payment_id' => null
        ]);
    }

    /**
     * Adjustment yaratish (manual corrections)
     */
    public function createAdjustment(
        int $customerId,
        float $amount,
        int $currencyId,
        string $type,
        string $description
    ): DebtLedger {
        $previousBalance = $this->getPreviousBalance($customerId, $currencyId);
        $newBalance = $type === 'debit'
            ? $previousBalance + $amount
            : $previousBalance - $amount;

        return DebtLedger::create([
            'customer_id' => $customerId,
            'date' => now(),
            'type' => $type,
            'amount' => abs($amount),
            'balance' => $newBalance,
            'currency_id' => $currencyId,
            'description' => $description,
            'is_opening_balance' => false,
            'reference_type' => 'adjustment'
        ]);
    }

    /**
     * Customer uchun barcha valyutalardagi balanslarni olish
     */
    public function getAllBalances(int $customerId): array
    {
        $balances = [];

        // Customer'ning barcha unique currency'larini topish
        $currencies = DebtLedger::where('customer_id', $customerId)
            ->distinct('currency_id')
            ->pluck('currency_id');

        foreach ($currencies as $currencyId) {
            $balance = $this->getLatestBalanceByCurrency($customerId, $currencyId);
            if ($balance != 0) { // Faqat nol bo'lmaganlarni qaytarish
                $balances[$currencyId] = $balance;
            }
        }

        return $balances;
    }

    /**
     * Oldingi balansni olish
     */
    private function getPreviousBalance(int $customerId, int $currencyId): float
    {
        return $this->getLatestBalanceByCurrency($customerId, $currencyId);
    }

    /**
     * Update order debit in ledger
     */
    public function updateOrderDebit(Order $order): void
    {
        // Delete old entry
        $this->deleteOrderDebits($order->id);

        // Create new entry with updated values
        $this->createOrderDebit($order);
    }

    /**
     * Delete order debits from ledger
     */
    public function deleteOrderDebits(int $orderId): void
    {
        DebtLedger::where('order_id', $orderId)
            ->where('type', 'debit')
            ->whereNull('payment_id')
            ->delete();
    }

    /**
     * Update payment credit in ledger
     */
    public function updatePaymentCredit(OrderPayment $payment): void
    {
        // Delete old entry
        $this->deletePaymentCredits($payment->id);

        // Create new entry with updated values
        if ($payment->customer_id) {
            $this->createPaymentCredit($payment);
        }
    }

    /**
     * Delete payment credits from ledger
     */
    public function deletePaymentCredits(int $paymentId): void
    {
        DebtLedger::where('payment_id', $paymentId)
            ->where('type', 'credit')
            ->delete();
    }

    /**
     * Create order change debit (refund) in ledger
     */
    public function createOrderChangeDebit(\Modules\Trade\Models\OrderChange $orderChange): ?DebtLedger
    {
        if (!$orderChange->order || !$orderChange->order->customer_id) {
            return null;
        }

        $previousBalance = $this->getPreviousBalance(
            $orderChange->order->customer_id,
            $orderChange->currency_id
        );

        return DebtLedger::create([
            'customer_id' => $orderChange->order->customer_id,
            'order_id' => $orderChange->order_id,
            'date' => $orderChange->date,
            'type' => 'debit',
            'amount' => $orderChange->amount,
            'balance' => $previousBalance + $orderChange->amount,
            'currency_id' => $orderChange->currency_id,
            'description' => "Qaytarim #{$orderChange->id}",
            'reference_type' => 'change'
        ]);
    }

    /**
     * Update order change debit in ledger
     */
    public function updateOrderChangeDebit(\Modules\Trade\Models\OrderChange $orderChange): void
    {
        // Delete old entry
        $this->deleteOrderChangeDebits($orderChange->id);

        // Create new entry with updated values
        $this->createOrderChangeDebit($orderChange);
    }

    /**
     * Delete order change debits from ledger
     */
    public function deleteOrderChangeDebits(int $orderChangeId): void
    {
        DebtLedger::where('reference_type', 'change')
            ->where('description', 'LIKE', "%#{$orderChangeId}%")
            ->delete();
    }

    /**
     * Recalculate customer balance for all currencies
     */
    public function recalculateCustomerBalance(int $customerId): void
    {
        // Get all debt ledger entries for customer
        $entries = DebtLedger::where('customer_id', $customerId)
            ->orderBy('date')
            ->orderBy('id')
            ->get()
            ->groupBy('currency_id');

        // Recalculate balance for each currency
        foreach ($entries as $currencyId => $currencyEntries) {
            $balance = 0;

            foreach ($currencyEntries as $entry) {
                if ($entry->type === 'debit') {
                    $balance += $entry->amount;
                } else {
                    $balance -= $entry->amount;
                }

                // Update balance if different
                if ($entry->balance != $balance) {
                    $entry->update(['balance' => $balance]);
                }
            }
        }
    }
}
