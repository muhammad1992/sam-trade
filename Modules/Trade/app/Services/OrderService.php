<?php

namespace Modules\Trade\Services;

use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Order;

class OrderService
{
    public function __construct(public CurrencyRateService $currencyRateService)
    {
    }

    /**
     * Total amount hisoblash
     */
    public function calculateTotalAmount(Order $order): float
    {
        //@todo currency conversion
        return $order->items->sum(function ($item) {
            return $item->amount * $item->price;
        });
    }

    /**
     * Paid amount hisoblash (currency conversion bilan)
     */
    public function calculatePaidAmount(Order $order): float
    {
        return $order->payments->sum(function ($payment) use ($order) {
            return $this->convertToOrderCurrency(
                $payment->amount,
                $payment->currency_id,
                $order->currency_id,
                $payment->date
            );
        });
    }

    public function calculateRemainingAmount(Order $order)
    {
        return $order->total_amount - $order->paid_amount;
    }

    /**
     * Payment status aniqlash
     */
    public function determinePaymentStatus(Order $order): string
    {
        $total = $order->total_amount ?? $this->calculateTotalAmount($order);
        $paid = $order->paid_amount ?? $this->calculatePaidAmount($order);

        if ($paid >= $total) {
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

        $this->currencyRateService->convert($amount, $fromCurrencyId, $toCurrencyId, $date->format('Y-m-d'));
        return $amount;
    }
}
