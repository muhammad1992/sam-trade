<?php

namespace Modules\Trade\Services;

use Modules\Cash\Models\Currency;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;

class DebtLedgerService
{

    /**
     * Opening balance yaratish
     */
    public function createOpeningBalance(
        int     $customerId,
        float   $amount,
        int     $currencyId,
        string  $date,
        ?string $description = null
    ): DebtLedger
    {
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
     * Order uchun debit ledger yaratish
     */
    public function createOrderDebit(Order $order, $previousBalance = null): ?DebtLedger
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

        if ($previousBalance === null) {
            $previousBalance = $this->getPreviousBalance(
                $order->customer_id,
                $order->currency_id
            );
        }

        return DebtLedger::create([
            'customer_id' => $order->customer_id,
            'order_id' => $order->id,
            'date' => $order->date,
            'type' => 'debit',
            'amount' => $debtAmount,  // Amount after discount
            'balance' => $previousBalance + $debtAmount,  // Balance with discounted amount
            'currency_id' => $order->currency_id,
            'description' => "Savdo #{$order->id}",
            'reference_type' => 'order'
        ]);
    }

    /**
     * Payment uchun credit ledger yaratish
     */
    public function createPaymentCredit(OrderPayment $payment, $previousBalance = null): ?DebtLedger
    {
        // Guard clause
        if (!$payment->customer_id) {
            return null;
        }

        if ($previousBalance === null) {
            $previousBalance = $this->getPreviousBalance(
                $payment->customer_id,
                $payment->currency_id
            );
        }

        return DebtLedger::create([
            'customer_id' => $payment->customer_id,
            'payment_id' => $payment->id,
            'order_id' => $payment->order_id,
            'date' => $payment->date,
            'type' => 'credit',
            'amount' => $payment->amount,
            'balance' => $previousBalance - $payment->amount,
            'currency_id' => $payment->currency_id,
            'description' => "To'lov #{$payment->id}",
            'reference_type' => 'payment'
        ]);
    }

    /**
     * Create order change debit (refund) in ledger
     */
    public function createOrderChangeDebit(OrderChange $orderChange, $previousBalance = null): ?DebtLedger
    {
        if (!$orderChange->order || !$orderChange->order->customer_id) {
            return null;
        }

        if ($previousBalance === null) {
            $previousBalance = $this->getPreviousBalance(
                $orderChange->order->customer_id,
                $orderChange->currency_id
            );
        }

        return DebtLedger::create([
            'customer_id' => $orderChange->order->customer_id,
            'order_id' => $orderChange->order_id,
            'date' => $orderChange->date,
            'type' => 'debit',
            'amount' => $orderChange->amount,
            'balance' => $previousBalance + $orderChange->amount,
            'currency_id' => $orderChange->currency_id,
            'description' => "Qaytim #{$orderChange->id}",
            'reference_type' => 'change'
        ]);
    }

    public function getLatestBalanceByCurrency(int $customerId, int $currencyId, $date = null, $dateIsLessThanOrEqual = true): float
    {
        $ledger = DebtLedger::where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->when($date, function ($query) use ($date, $dateIsLessThanOrEqual) {
                $query->where('date', ($dateIsLessThanOrEqual ? '<=' : '<'), $date);
            })
            ->latest('date')
            ->latest(DebtLedger::CREATED_AT)
            ->latest('id')
            ->first();

        return $ledger ? $ledger->balance : 0;
    }

    /**
     * Adjustment yaratish (manual corrections)
     */
    public function createAdjustment(
        int    $customerId,
        float  $amount,
        int    $currencyId,
        string $type,
        string $description
    ): DebtLedger
    {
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
     * Update order change debit in ledger
     */
    public function updateOrderChangeDebit(OrderChange $orderChange): void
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

    public function rewriteCustomerAllHistory(int $customerId): void
    {
        $currencyIds = Currency::pluck('id')->toArray();
        foreach ($currencyIds as $currencyId) {
            $this->rewriteCustomerHistory($customerId, $currencyId);
        }
    }

    public function rewriteCustomerHistory(int $customerId, int $currencyId, $date_from = null): void
    {
        $this->deleteCalculatedHistory($customerId, $currencyId, $date_from);

        // 1. oldingi balansni olish
        if ($date_from) {
            $balance = $this->getLatestBalanceByCurrency($customerId, $currencyId, $date_from, false);
        } else {
            // debt_ledgers.is_opening_balance = true
            $balance = $this->getOpeningAmount($customerId, $currencyId);
        }


        //2. events: order, payment, order_change
        $events = $this->buildEventsForCurrency($customerId, $currencyId);

        foreach ($events as $date => $eventList) {

            $eventList = $this->sortByOrderIdInSameDate($eventList);

            foreach ($eventList as $event) {
                if ($event instanceof Order) {
                    $saved = $this->createOrderDebit($event, $balance);
                    if (isset($saved->balance)) {
                        $balance = $saved->balance;
                    }
                } elseif ($event instanceof OrderPayment) {
                    $saved = $this->createPaymentCredit($event);
                    if (isset($saved->balance)) {
                        $balance = $saved->balance;
                    }
                } elseif ($event instanceof OrderChange) {
                    $saved = $this->createOrderChangeDebit($event);
                    if (isset($saved->balance)) {
                        $balance = $saved->balance;
                    }
                }
            }
        }
    }

    private function sortByOrderIdInSameDate($events): array
    {
        usort($events, function ($a, $b) {
            // 1. Avval order_id bo'yicha sort (null'lar oxirga)
            $aOrderId = $a->order_id ?? ($a instanceof Order ? $a->id : 99999999);
            $bOrderId = $b->order_id ?? ($b instanceof Order ? $b->id : 99999999);

            if ($aOrderId !== $bOrderId) {
                return $aOrderId <=> $bOrderId;
            }

            // 2. Bir xil order_id bo'lsa, model turi bo'yicha: Order < OrderPayment < OrderChange
            $aType = $a instanceof Order ? 1 : ($a instanceof OrderPayment ? 2 : 3);
            $bType = $b instanceof Order ? 1 : ($b instanceof OrderPayment ? 2 : 3);

            if ($aType !== $bType) {
                return $aType <=> $bType;
            }

            // 4. keyin id bo'yicha'
            return $a->id <=> $b->id;
        });

        return $events;
    }

    /**
     * Currency uchun events yaratish
     */
    protected function buildEventsForCurrency(int $customerId, int $currencyId): array
    {
        $orderEvents = Order::where('currency_id', $currencyId)
            ->where('customer_id', $customerId)
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $paymentEvents = OrderPayment::where('currency_id', $currencyId)
            ->where(function ($query) use ($customerId) {
                $query
                    ->where('customer_id', $customerId)
                    ->orWhereHas('order', function ($query) use ($customerId) {
                        $query->where('customer_id', $customerId);
                    });
            })
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $changeEvents = OrderChange::where('currency_id', $currencyId)
            ->whereHas('order', function ($query) use ($customerId) {
                $query->where('customer_id', $customerId);
            })
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        $res = [];

        foreach ($orderEvents as $order) {
            $date = $order->date->format('Y-m-d');
            if (!isset($res[$date])) {
                $res[$date] = [];
            }
            $res[$date][] = $order;
        }

        foreach ($paymentEvents as $payment) {
            $date = $payment->date->format('Y-m-d');
            if (!isset($res[$date])) {
                $res[$date] = [];
            }
            $res[$date][] = $payment;
        }

        foreach ($changeEvents as $change) {
            $date = $change->date->format('Y-m-d');
            if (!isset($res[$date])) {
                $res[$date] = [];
            }
            $res[$date][] = $change;
        }

        return $res;
    }

    public function getOpeningAmount(int $customerId, int $currencyId): float
    {
        return DebtLedger::where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->where('is_opening_balance', true)
            ->value('balance')->balance ?? 0.0;
    }

    public function getOpeningDate(int $customerId): ?string
    {
        return DebtLedger::where('customer_id', $customerId)
            ->where('is_opening_balance', true)
            ->orderBy('date')
            ->value('date');
    }

    private function deleteCalculatedHistory(int $customerId, int $currencyId, $date_from = null): void
    {
        DebtLedger::where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->when($date_from, function ($query) use ($date_from) {
                $query->where('date', '>=', $date_from);
            })
            ->where('is_opening_balance', false)
            ->delete();
    }
}
