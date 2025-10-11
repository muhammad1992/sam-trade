<?php

namespace Modules\Trade\Services;

use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;

class OrderService
{
    public function __construct(public CurrencyRateService $currencyRateService)
    {
    }

    /**
     * Total amount hisoblash (oddiy sum)
     * OrderItem.price allaqachon order.currency_id da saqlanadi
     */
    public function calculateTotalAmount(Order $order): float
    {
        $order->load('items');

        return $order->items->sum(function ($orderItem) {
            // OrderItem.price ALWAYS in order currency
            // No conversion needed!
            return $orderItem->amount * $orderItem->price;
        });
    }

    /**
     * Paid amount hisoblash (currency conversion bilan)
     * To'g'ridan-to'g'ri payments'dan hisoblanadi (allocations'siz)
     * Order changes (qaytimlar) ni hisobga oladi
     */
    public function calculatePaidAmount(Order $order): float
    {
        $order->load(['payments', 'changes']);
        $paid = 0.0;

        // Payments qo'shish
        foreach ($order->payments as $payment) {
            $amount = (float)($payment->amount ?? 0);
            if ($amount > 0) {
                // Agar payment valyutasi order valyutasidan farq qilsa, konversiya
                if ($payment->currency_id !== $order->currency_id) {
                    $paid += $this->convertToOrderCurrency(
                        $amount,
                        $payment->currency_id,
                        $order->currency_id,
                        $payment->date
                    );
                } else {
                    $paid += $amount;
                }
            }
        }

        // Changes (qaytimlar) ayirish
        foreach ($order->changes as $change) {
            $amount = (float)($change->amount ?? 0);
            if ($amount > 0) {
                // Agar change valyutasi order valyutasidan farq qilsa, konversiya
                if ($change->currency_id !== $order->currency_id) {
                    $paid -= $this->convertToOrderCurrency(
                        $amount,
                        $change->currency_id,
                        $order->currency_id,
                        $change->date
                    );
                } else {
                    $paid -= $amount;
                }
            }
        }

        return $paid;
    }

    /**
     * Order'ning cache field'larini yangilash
     */
    public function updateCachedFields(Order $order): void
    {
        $order->total_amount = $this->calculateTotalAmount($order);

        // Agar customer mavjud bo'lsa - allocations'dan
        if ($order->customer_id) {
            $order->paid_amount = $this->calculatePaidFromAllocations($order);
        } else {
            // Customer'siz - to'g'ridan-to'g'ri payments'dan
            $order->paid_amount = $this->calculatePaidAmount($order);
        }

        $order->remaining_amount = $order->total_amount - $order->discount - $order->paid_amount;
        $order->payment_status = $this->determinePaymentStatus($order);
        $order->saveQuietly();
    }

    /**
     * PaymentAllocation'lardan paid amount hisoblash
     */
    public function calculatePaidFromAllocations(Order $order): float
    {
        return PaymentAllocation::where('order_id', $order->id)
            ->sum('amount_in_order_currency') ?: 0;
    }


    /**
     * Barcha orderlarning cache'larini yangilash (batch update)
     */
    public function recalculateAllOrders(int $customerId): void
    {
        $orders = Order::where('customer_id', $customerId)->get();

        foreach ($orders as $order) {
            $this->updateCachedFields($order);
        }
    }


    /**
     * Order qarzini hisoblash va yangilash
     * Agar customer mavjud bo'lsa, FIFO ishlatiladi
     * Agar customer yo'q bo'lsa, to'g'ridan-to'g'ri hisob
     */
    public function calculateDebt(Order $order, bool $update = true): float
    {
        $total = $this->calculateTotalAmount($order);

        // Customer mavjud bo'lsa - allocations'dan, aks holda - to'g'ridan-to'g'ri payments'dan
        if ($order->customer_id) {
            // Allocations'dan hisoblash (FIFO)
            $paid = $this->calculatePaidFromAllocations($order);
        } else {
            // To'g'ridan-to'g'ri payments'dan
            $paid = $this->calculatePaidAmount($order);
        }

        $debt = $total - $paid - $order->discount;

        // Small float tolerance
        if (abs($debt) < 0.0001) {
            $debt = 0.0;
        }

        if ($update) {
            $order->debt = $debt;
            $order->saveQuietly();
        }

        return $debt;
    }

    /**
     * Payment status aniqlash
     */
    public function determinePaymentStatus(Order $order): string
    {
        // remaining_amount ga qarab status aniqlash
        $remaining = $order->remaining_amount ??
            ($order->total_amount - $order->discount - $order->paid_amount);

        $paid = $order->paid_amount ?? 0;

        if ($remaining <= 0.0001) {
            return 'paid';
        } elseif ($paid > 0) {
            return 'partial';
        }

        return 'unpaid';
    }

    /**
     * Currency conversion (private helper method)
     */
    private function convertToOrderCurrency(
        float $amount,
        int   $fromCurrencyId,
        int   $toCurrencyId,
              $date
    ): float
    {
        // Agar currency bir xil bo'lsa
        if ($fromCurrencyId === $toCurrencyId) {
            return $amount;
        }

        // Date formatini tekshirish
        $dateString = is_string($date) ? $date : $date->format('Y-m-d');

        return $this->currencyRateService->convert(
            $amount,
            $fromCurrencyId,
            $toCurrencyId,
            $dateString
        );
    }
}
