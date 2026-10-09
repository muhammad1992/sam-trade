<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Currency;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;

class DebtLedgerService
{
    public function __construct(
        protected CurrencyRateService $currencyRateService,
        protected PaymentService $paymentService
    ) {}

    /**
     * Opening balance yaratish
     * debt_ledgers.is_opening_balance=true bo'lgan yozuvlar yaratish
     * Bu mijozning boshlang'ich qarzi yoki predoplatasi uchun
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
            'payment_id' => null,
        ]);
    }

    public function getOpeningAmount(int $customerId, int $currencyId): float
    {
        return DebtLedger::where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->where('is_opening_balance', true)
            ->value('balance') ?? 0.0;
    }

    public function getOpeningDate(int $customerId): ?string
    {
        return DebtLedger::where('customer_id', $customerId)
            ->where('is_opening_balance', true)
            ->orderBy('date')
            ->value('date');
    }

    /**
     * Order yaratilganda debt ledger'ga debit yozish
     */
    public function handleOrderCreated(object $order): void
    {
        // Total amount hisoblash (discount'larni hisobga olgan holda)
        // Net amount = total_amount - discount
        $totalAmount = $order->total_amount ?? $order->calculated_total ?? 0;
        $discount = $order->discount ?? 0;
        $netAmount = $totalAmount - $discount;

        if ($netAmount <= 0) {
            return;
        }

        DebtLedger::create([
            'customer_id' => $order->customer_id,
            'date' => $order->date,
            'type' => 'debit',
            'amount' => $netAmount,
            'balance' => 0, // Will be recalculated later
            'currency_id' => $order->currency_id,
            'description' => "Order #{$order->id}",
            'reference_type' => 'order',
            'order_id' => $order->id,
            'payment_id' => null,
            'is_opening_balance' => false,
        ]);
    }

    /**
     * Payment yaratilganda debt ledger'ga credit yozish
     * Currency conversion logikasi bu yerda amalga oshiriladi
     */
    public function handlePaymentCreated(object $payment): void
    {
        $customerId = $payment->resolved_customer_id ?? $payment->customer_id;
        $amount = $payment->amount;
        $currencyId = $payment->currency_id;
        $description = "Payment #{$payment->id}";

        // Agar payment order'ga bog'langan bo'lsa
        if ($payment->order_id) {
            $order = DB::table('orders')
                ->where('id', $payment->order_id)
                ->first();

            if ($order && $order->currency_id != $payment->currency_id) {
                // Currency conversion kerak
                $convertedAmount = $this->currencyRateService->convert(
                    $amount,
                    $payment->currency_id,
                    $order->currency_id,
                    $payment->date,
                    isset($payment->exchange_rate) ? (float) $payment->exchange_rate : null
                );

                $currencyId = $order->currency_id;
                $amount = $convertedAmount;
                $fromCurrency = Currency::find($payment->currency_id);
                $toCurrency = Currency::find($order->currency_id);
                $description .= " (Converted from {$payment->amount}{$fromCurrency->name} to {$convertedAmount}{$toCurrency->name})";
            }
        }

        DebtLedger::create([
            'customer_id' => $customerId,
            'date' => $payment->date,
            'type' => 'credit',
            'amount' => $amount,
            'balance' => 0, // Will be recalculated later
            'currency_id' => $currencyId,
            'description' => $description,
            'reference_type' => 'payment',
            'order_id' => $payment->order_id,
            'payment_id' => $payment->id,
            'is_opening_balance' => false,
        ]);
    }

    /**
     * Order change (qaytim) yaratilganda debt ledger'ga debit yozish
     */
    public function handleOrderChangeCreated(object $change): void
    {
        $amount = $change->amount;

        if ($amount <= 0) {
            return;
        }

        // Qaytim boshqa valyutada berilgan bo'lsa, order valyutasiga o'z kursi bilan o'giriladi
        $currencyId = $change->order_currency_id ?? $change->currency_id;
        $description = "Refund/Change for Order #{$change->order_id}";

        if ($change->currency_id != $currencyId) {
            $convertedAmount = $this->currencyRateService->convert(
                $amount,
                $change->currency_id,
                $currencyId,
                $change->date,
                isset($change->exchange_rate) ? (float) $change->exchange_rate : null
            );

            $fromCurrency = Currency::find($change->currency_id);
            $toCurrency = Currency::find($currencyId);
            $description .= " (Converted from {$amount}{$fromCurrency->name} to {$convertedAmount}{$toCurrency->name})";
            $amount = $convertedAmount;
        }

        DebtLedger::create([
            'customer_id' => $change->customer_id,
            'date' => $change->date,
            'type' => 'debit',
            'amount' => $amount,
            'balance' => 0, // Will be recalculated later
            'currency_id' => $currencyId,
            'description' => $description,
            'reference_type' => 'change',
            'order_id' => $change->order_id,
            'payment_id' => null,
            'is_opening_balance' => false,
        ]);
    }

    /**
     * Running balance'larni qayta hisoblash
     */
    public function recalculateRunningBalances(int $customerId): void
    {
        // Currency'lar bo'yicha guruhlash
        $currencies = DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->distinct()
            ->pluck('currency_id');

        foreach ($currencies as $currencyId) {
            $runningBalance = 0;

            $entries = DB::table('debt_ledgers')
                ->where('customer_id', $customerId)
                ->where('currency_id', $currencyId)
                ->orderBy('date')
                ->orderBy('id')
                ->get();

            foreach ($entries as $entry) {
                if ($entry->type === 'debit') {
                    $runningBalance += $entry->amount;
                } else {
                    $runningBalance -= $entry->amount;
                }

                DB::table('debt_ledgers')
                    ->where('id', $entry->id)
                    ->update(['balance' => $runningBalance]);
            }
        }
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
}
