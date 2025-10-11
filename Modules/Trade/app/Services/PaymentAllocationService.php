<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;

class PaymentAllocationService
{
    protected CurrencyRateService $currencyRateService;
    protected OrderService $orderService;

    public function __construct(
        CurrencyRateService $currencyRateService,
        OrderService $orderService
    ) {
        $this->currencyRateService = $currencyRateService;
        $this->orderService = $orderService;
    }

    /**
     * Customer uchun barcha payment'larni FIFO tartibda qayta hisoblash
     */
    public function recalculateCustomerAllocations(int $customerId): void
    {
        DB::transaction(function () use ($customerId) {
            // 1. Eski allocation'larni o'chirish
            $this->deleteCustomerAllocations($customerId);

            // 2. Orders'larni yuklab olish
            $orders = $this->getCustomerOrders($customerId);

            if ($orders->isEmpty()) {
                return;
            }

            // 3. Currency bo'yicha guruhlash
            $ordersByCurrency = $orders->groupBy('currency_id');

            // 4. Har bir order uchun allocated summa
            $allocatedByOrder = [];
            foreach ($orders as $order) {
                $allocatedByOrder[$order->id] = 0.0;
            }

            // 5. Har bir currency uchun FIFO
            foreach ($ordersByCurrency as $currencyId => $currencyOrders) {
                $this->processPaymentsForCurrency(
                    $customerId,
                    $currencyId,
                    $currencyOrders,
                    $allocatedByOrder
                );
            }

            // 6. Cross-currency payments
            $this->processCrossCurrencyPayments($customerId, $orders, $allocatedByOrder);
        });
    }

    /**
     * Currency bo'yicha payment'larni ishlash (FIFO)
     */
    protected function processPaymentsForCurrency(
        int $customerId,
        int $currencyId,
        Collection $orders,
        array &$allocatedByOrder
    ): void {
        // Events yaratish (payments va changes)
        $events = $this->buildEventsForCurrency($orders, $currencyId);

        // Deficit tracking
        $deficit = 0.0;

        foreach ($events as $event) {
            // Change (qaytim) - deficit yaratish
            if ($event['type'] === 'change') {
                $deficit += (float)$event['amount'];
                continue;
            }

            // Payment
            $remainingPayment = (float)$event['amount'];
            if ($remainingPayment <= 0) {
                continue;
            }

            // Avval deficit'ni qoplash
            if ($deficit > 0) {
                $offset = min($remainingPayment, $deficit);
                $deficit -= $offset;
                $remainingPayment -= $offset;
            }

            if ($remainingPayment <= 0) {
                continue;
            }

            // Order'larga taqsimlash (FIFO)
            foreach ($orders as $order) {
                $needAmount = $this->calculateOrderNeed($order, $allocatedByOrder[$order->id]);
                if ($needAmount <= 0) {
                    continue;
                }

                $applyAmount = min($remainingPayment, $needAmount);

                // Allocation yaratish
                $this->createAllocation([
                    'payment_id' => $event['payment_id'],
                    'order_id' => $order->id,
                    'customer_id' => $customerId,
                    'amount' => $applyAmount,
                    'amount_in_order_currency' => $applyAmount,
                    'currency_id' => $currencyId,
                    'exchange_rate' => 1.0,
                    'allocation_date' => $event['date'],
                    'allocation_type' => 'payment',
                    'created_by' => auth()->id()
                ]);

                $allocatedByOrder[$order->id] += $applyAmount;
                $remainingPayment -= $applyAmount;

                if ($remainingPayment <= 0.0000001) {
                    break;
                }
            }
        }
    }

    /**
     * Cross-currency payment'larni ishlash
     */
    protected function processCrossCurrencyPayments(
        int $customerId,
        Collection $orders,
        array &$allocatedByOrder
    ): void {
        $payments = OrderPayment::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($payments as $payment) {
            // Already allocated amount
            $alreadyAllocated = $this->getAllocatedAmountForPayment($payment->id);
            $remainingPayment = $payment->amount - $alreadyAllocated;

            if ($remainingPayment <= 0) {
                continue;
            }

            foreach ($orders as $order) {
                // Skip same currency (already handled)
                if ($payment->currency_id == $order->currency_id) {
                    continue;
                }

                $needAmount = $this->calculateOrderNeed($order, $allocatedByOrder[$order->id]);
                if ($needAmount <= 0) {
                    continue;
                }

                // Convert payment to order currency
                $convertedAmount = $this->currencyRateService->convert(
                    $remainingPayment,
                    $payment->currency_id,
                    $order->currency_id,
                    $payment->date->format('Y-m-d')
                );

                $applyAmount = min($convertedAmount, $needAmount);
                $applyAmountInPaymentCurrency = $applyAmount;

                if ($convertedAmount > 0) {
                    $applyAmountInPaymentCurrency = ($applyAmount / $convertedAmount) * $remainingPayment;
                }

                // Create allocation
                $this->createAllocation([
                    'payment_id' => $payment->id,
                    'order_id' => $order->id,
                    'customer_id' => $customerId,
                    'amount' => $applyAmountInPaymentCurrency,
                    'amount_in_order_currency' => $applyAmount,
                    'currency_id' => $payment->currency_id,
                    'exchange_rate' => $convertedAmount > 0 ? $convertedAmount / $remainingPayment : 0,
                    'allocation_date' => $payment->date,
                    'allocation_type' => 'payment',
                    'created_by' => auth()->id()
                ]);

                $allocatedByOrder[$order->id] += $applyAmount;
                $remainingPayment -= $applyAmountInPaymentCurrency;

                if ($remainingPayment <= 0.0000001) {
                    break;
                }
            }
        }
    }

    /**
     * Order uchun qancha to'lov kerakligini hisoblash
     */
    protected function calculateOrderNeed(Order $order, float $allocated): float
    {
        $total = $this->orderService->calculateTotalAmount($order);
        $discount = (float)$order->discount;
        $need = $total - $discount - $allocated;
        return $need > 0 ? $need : 0.0;
    }

    /**
     * Currency uchun events yaratish
     */
    protected function buildEventsForCurrency(Collection $orders, int $currencyId): Collection
    {
        $paymentEvents = $orders->flatMap(fn(Order $o) => $o->payments
            ->filter(fn(OrderPayment $p) => $p->currency_id == $currencyId)
            ->map(function (OrderPayment $p) {
                return [
                    'type' => 'payment',
                    'id' => $p->id,
                    'date' => $p->date,
                    'currency_id' => $p->currency_id,
                    'amount' => (float)($p->amount ?? 0),
                    'payment_id' => $p->id,
                ];
            }));

        $changeEvents = $orders->flatMap(fn(Order $o) => $o->changes
            ->filter(fn(OrderChange $c) => $c->currency_id == $currencyId)
            ->map(function (OrderChange $c) {
                return [
                    'type' => 'change',
                    'id' => $c->id,
                    'date' => $c->date,
                    'currency_id' => $c->currency_id,
                    'amount' => (float)($c->amount ?? 0),
                ];
            }));

        return $paymentEvents->merge($changeEvents)->sortBy([
            ['date', 'asc'],
            ['id', 'asc'],
        ])->values();
    }

    /**
     * Customer order'larini olish
     */
    protected function getCustomerOrders(int $customerId): Collection
    {
        return Order::query()
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->with(['items', 'payments', 'changes'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Allocation yaratish
     */
    public function createAllocation(array $data): PaymentAllocation
    {
        return PaymentAllocation::create($data);
    }

    /**
     * Customer uchun barcha allocation'larni o'chirish
     */
    public function deleteCustomerAllocations(int $customerId): void
    {
        PaymentAllocation::where('customer_id', $customerId)
            ->where('allocation_type', 'payment')
            ->delete();
    }

    /**
     * Payment uchun allocation'larni o'chirish
     */
    public function deletePaymentAllocations(int $paymentId): void
    {
        PaymentAllocation::where('payment_id', $paymentId)->delete();
    }

    /**
     * Order uchun allocated summani olish
     */
    public function getAllocatedAmountForOrder(int $orderId): float
    {
        return PaymentAllocation::where('order_id', $orderId)
            ->sum('amount_in_order_currency') ?: 0.0;
    }

    /**
     * Payment uchun allocated summani olish
     */
    public function getAllocatedAmountForPayment(int $paymentId): float
    {
        return PaymentAllocation::where('payment_id', $paymentId)
            ->sum('amount') ?: 0.0;
    }
}