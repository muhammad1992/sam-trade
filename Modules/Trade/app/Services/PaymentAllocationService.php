<?php

namespace Modules\Trade\Services;

use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;

class PaymentAllocationService
{
    public function __construct(
        protected CurrencyRateService $currencyRateService,
        protected OrderService $orderService,
        protected PaymentService $paymentService
    ) {
    }

    /**
     * Payment'ni FIFO tamoyili bo'yicha allocation qilish
     *
     * @param object $payment
     * @return float Overpayment amount if any
     */
    public function allocatePayment(object $payment): float
    {
        $customerId = $payment->resolved_customer_id ?? $payment->customer_id;
        $paymentAmount = $payment->amount;
        $paymentCurrencyId = $payment->currency_id;

        // Agar payment ma'lum bir order'ga bog'langan bo'lsa
        if ($payment->order_id) {
            $order = DB::table('orders')
                ->where('id', $payment->order_id)
                ->first();

            if ($order) {
                // Currency conversion kerak bo'lishi mumkin
                $amountToAllocate = $paymentAmount;

                if ($order->currency_id != $paymentCurrencyId) {
                    $amountToAllocate = $this->currencyRateService->convert(
                        $paymentAmount,
                        $paymentCurrencyId,
                        $order->currency_id,
                        $payment->date
                    );
                }

                // Check how much is still needed for this order
                $currentPaid = DB::table('payment_allocations')
                    ->where('order_id', $order->id)
                    ->whereIn('allocation_type', ['payment', 'credit'])
                    ->whereNull('deleted_at')
                    ->sum('amount');

                $currentChanges = DB::table('payment_allocations')
                    ->where('order_id', $order->id)
                    ->where('allocation_type', 'change')
                    ->whereNull('deleted_at')
                    ->sum('amount');

                $alreadyPaid = $currentPaid - $currentChanges;
                // Net order amount = total_amount - discount
                $netOrderAmount = $order->total_amount - ($order->discount ?? 0);
                $stillNeeded = $netOrderAmount - $alreadyPaid;

                // Only allocate what's needed
                $actualAllocation = min($amountToAllocate, $stillNeeded);

                if ($actualAllocation > 0) {
                    // Shu order uchun allocation yaratish
                    $this->createAllocation(
                        $customerId,
                        $payment->id,
                        $order->id,
                        $actualAllocation,
                        $order->currency_id,
                        $payment->date
                    );

                    // Order'ning paid_amount'ini yangilash
                    $this->updateOrderPaidAmount($order->id);
                }

                // If there's overpayment, allocate it via FIFO
                $overpayment = max(0, $amountToAllocate - $actualAllocation);

                if ($overpayment > 0 && $order->currency_id == $paymentCurrencyId) {
                    // For same currency overpayment, use FIFO
                    $tempPayment = clone $payment;
                    $tempPayment->amount = $overpayment;
                    $tempPayment->order_id = null; // Clear order_id to force FIFO

                    return $this->allocatePaymentFIFO($tempPayment);
                } elseif ($overpayment > 0 && $order->currency_id != $paymentCurrencyId) {
                    // For cross-currency, convert back to original currency and use FIFO
                    // Overpayment is in order currency, convert back to payment currency
                    $overpaymentInPaymentCurrency = $this->currencyRateService->convert(
                        $overpayment,
                        $order->currency_id,
                        $paymentCurrencyId,
                        $payment->date
                    );

                    $tempPayment = clone $payment;
                    $tempPayment->amount = $overpaymentInPaymentCurrency;
                    $tempPayment->order_id = null; // Clear order_id to force FIFO

                    return $this->allocatePaymentFIFO($tempPayment);
                }

                return $overpayment;
            }
        } else {
            // FIFO bo'yicha allocation qilish
            return $this->allocatePaymentFIFO($payment);
        }

        return 0;
    }

    /**
     * Payment'ni FIFO tamoyili bo'yicha allocation qilish
     *
     * @param object $payment
     * @return float Remaining amount (overpayment/credit)
     */
    protected function allocatePaymentFIFO(object $payment): float
    {
        $customerId = $payment->resolved_customer_id ?? $payment->customer_id;
        $remainingAmount = $payment->amount;
        $paymentCurrencyId = $payment->currency_id;

        // Eng eski to'lanmagan orderlarni olish
        $unpaidOrders = DB::table('orders')
            ->where('customer_id', $customerId)
            ->where('currency_id', $paymentCurrencyId) // Faqat bir xil currency
            ->whereRaw('(total_amount - COALESCE(discount, 0)) > paid_amount')
            ->whereNull('deleted_at')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($unpaidOrders as $order) {
            if ($remainingAmount <= 0) {
                break;
            }

            // Net order amount = total_amount - discount
            $netOrderAmount = $order->total_amount - ($order->discount ?? 0);
            $orderDebt = $netOrderAmount - $order->paid_amount;
            $amountToAllocate = min($remainingAmount, $orderDebt);

            // Allocation yaratish
            $this->createAllocation(
                $customerId,
                $payment->id,
                $order->id,
                $amountToAllocate,
                $paymentCurrencyId,
                $payment->date
            );

            // Order'ning paid_amount'ini yangilash
            $this->updateOrderPaidAmount($order->id);

            $remainingAmount -= $amountToAllocate;
        }

        // Agar payment'dan ortiq qolsa (predoplata)
        if ($remainingAmount > 0) {
            // Predoplata sifatida saqlanadi, allocation yo'q
            // debt_ledger'da credit sifatida ko'rinadi
            // Bu credit keyingi orderlar uchun automatic allocate qilinadi
            return $remainingAmount;  // Return overpayment amount for tracking
        }

        return 0;
    }

    /**
     * Allocate existing credit balance to order
     * Used when customer has prepayment/credit that should be automatically applied
     *
     * @param int $customerId
     * @param int $orderId
     * @param float $amount
     * @param int $currencyId
     * @param string $date
     * @return void
     */
    public function allocateCreditToOrder(
        int $customerId,
        int $orderId,
        float $amount,
        int $currencyId,
        string $date
    ): void {
        // Create allocation for credit (no payment_id as it's from opening balance or overpayment)
        $this->createAllocation(
            $customerId,
            null,  // No specific payment
            $orderId,
            $amount,
            $currencyId,
            $date,
            'credit'  // Type: credit allocation from existing balance
        );

        // Update order paid_amount
        $this->updateOrderPaidAmount($orderId);
    }

    /**
     * Order change (qaytim) uchun allocation
     *
     * @param object $change
     * @return void
     */
    public function allocateOrderChange(object $change): void
    {
        $customerId = $change->customer_id;
        $changeAmount = $change->amount;

        if ($changeAmount <= 0) {
            return;
        }

        // Order change order'ga bog'langan, shu order'dan ayriladi
        if ($change->order_id) {
            $this->createAllocation(
                $customerId,
                null, // payment_id yo'q
                $change->order_id,
                -$changeAmount, // Manfiy, chunki qaytim
                $change->order_currency_id ?? $change->currency_id,
                $change->date,
                'change',
                $change->id
            );

            // Order'ning paid_amount'ini yangilash
            $this->updateOrderPaidAmount($change->order_id);
        }
    }

    /**
     * Allocation yaratish
     *
     * @param int $customerId
     * @param int|null $paymentId
     * @param int $orderId
     * @param float $amount
     * @param int $currencyId
     * @param string $date
     * @param string $type
     * @param int|null $changeId
     * @return void
     */
    protected function createAllocation(
        int $customerId,
        ?int $paymentId,
        int $orderId,
        float $amount,
        int $currencyId,
        string $date,
        string $type = 'payment',
        ?int $changeId = null
    ): void {
        $data = [
            'customer_id' => $customerId,
            'payment_id' => $paymentId,
            'order_id' => $orderId,
            'amount' => abs($amount),
            'currency_id' => $currencyId,
            'allocation_date' => $date,
            'allocation_type' => $type, // 'payment' yoki 'change'
            'notes' => $type === 'change' ? "Order change (refund) allocation" : null
        ];

        // Exchange rate va order currency amount hisobini qo'shish kerak bo'lsa
        if ($type === 'payment' && $paymentId) {
            $payment = DB::table('order_payments')->where('id', $paymentId)->first();
            $order = DB::table('orders')->where('id', $orderId)->first();

            if ($payment && $order && $payment->currency_id != $order->currency_id) {
                // Currency conversion bo'lgan
                $data['amount_in_order_currency'] = $amount;
                $data['exchange_rate'] = $amount / $payment->amount; // Conversion rate
            }
        }

        PaymentAllocation::create($data);
    }

    /**
     * Order'ning paid_amount va remaining_amount'ini yangilash
     *
     * @param int $orderId
     * @return void
     */
    protected function updateOrderPaidAmount(int $orderId): void
    {
        // Payment allocations
        $totalPayments = DB::table('payment_allocations')
            ->where('order_id', $orderId)
            ->where('allocation_type', 'payment')
            ->whereNull('deleted_at')
            ->sum('amount');

        // Credit allocations (from opening balance or overpayments)
        $totalCredits = DB::table('payment_allocations')
            ->where('order_id', $orderId)
            ->where('allocation_type', 'credit')
            ->whereNull('deleted_at')
            ->sum('amount');

        // Qaytimlarni hisoblash
        $totalChanges = DB::table('payment_allocations')
            ->where('order_id', $orderId)
            ->where('allocation_type', 'change')
            ->whereNull('deleted_at')
            ->sum('amount');

        $paidAmount = $totalPayments + $totalCredits - $totalChanges;

        // Order'ni yangilash
        $order = DB::table('orders')->where('id', $orderId)->first();

        if ($order) {
            // Net order amount = total_amount - discount
            $netOrderAmount = $order->total_amount - ($order->discount ?? 0);
            $remainingAmount = $netOrderAmount - $paidAmount;

            DB::table('orders')
                ->where('id', $orderId)
                ->update([
                    'paid_amount' => $paidAmount,
                    'remaining_amount' => $remainingAmount
                ]);
        }
    }
}
