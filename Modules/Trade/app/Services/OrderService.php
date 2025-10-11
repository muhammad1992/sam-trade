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
     * Total amount hisoblash (currency conversion bilan)
     */
    public function calculateTotalAmount(Order $order): float
    {
        // Order itemlarini with('item') bilan yuklash kerak bo'lishi mumkin
        $order->load('items.item');

        return $order->items->sum(function ($orderItem) use ($order) {
            // OrderItem dagi price allaqachon order currency da bo'lishi kerak
            // Agar item currency'si boshqa bo'lsa, konversiya qilamiz
            $itemAmount = $orderItem->amount * $orderItem->price;

            // Agar item mavjud bo'lsa va currency boshqa bo'lsa
            if ($orderItem->item && $orderItem->item->currency_id &&
                $orderItem->item->currency_id !== $order->currency_id) {

                return $this->convertToOrderCurrency(
                    $itemAmount,
                    $orderItem->item->currency_id,
                    $order->currency_id,
                    $order->date
                );
            }

            return $itemAmount;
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
