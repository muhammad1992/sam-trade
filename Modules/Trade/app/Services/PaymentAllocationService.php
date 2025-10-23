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
        // Validate customer ID
        if ($customerId <= 0) {
            return;
        }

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

            // 4. Har bir order uchun allocated summa tracker
            $allocatedByOrder = [];
            foreach ($orders as $order) {
                // Validate order ID
                if ($order->id > 0) {
                    $allocatedByOrder[$order->id] = 0.0;
                }
            }

            // 5. Har bir currency uchun FIFO
            foreach ($ordersByCurrency as $currencyId => $currencyOrders) {
                // Validate currency ID
                if ($currencyId > 0 && $currencyOrders->isNotEmpty()) {
                    $this->processPaymentsForCurrency(
                        $customerId,
                        $currencyId,
                        $currencyOrders,
                        $allocatedByOrder
                    );
                }
            }

            // 6. Cross-currency payments
            $this->processCrossCurrencyPayments($customerId, $orders, $allocatedByOrder);

            // 7. Update cached fields for all customer orders
            foreach ($orders as $order) {
                $this->orderService->updateCachedFields($order);
            }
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

        // Add unlinked payments for this currency (payments without order_id)
        // Also include payments where customer_id is null but order has this customer
        $unlinkedPayments = OrderPayment::where('currency_id', $currencyId)
            ->where(function ($query) use ($customerId) {
                $query->where('customer_id', $customerId)
                    ->orWhere(function ($q) use ($customerId) {
                        $q->whereNull('customer_id')
                          ->whereHas('order', function ($orderQuery) use ($customerId) {
                              $orderQuery->where('customer_id', $customerId);
                          });
                    });
            })
            ->whereNull('order_id')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($unlinkedPayments as $payment) {
            $events->push([
                'type' => 'payment',
                'id' => $payment->id,
                'date' => $payment->date,
                'currency_id' => $payment->currency_id,
                'amount' => (float)($payment->amount ?? 0),
                'payment_id' => $payment->id,
            ]);
        }

        // Re-sort events after adding unlinked payments
        $events = $events->sortBy([
            ['date', 'asc'],
            ['id', 'asc'],
        ])->values();

        // Deficit tracking
        $deficit = 0.0;

        foreach ($events as $event) {
            // Validate event amount
            $eventAmount = (float)($event['amount'] ?? 0);

            // Change (qaytim) - deficit yaratish
            if ($event['type'] === 'change') {
                if ($eventAmount > 0) {
                    $deficit += $eventAmount;
                }
                continue;
            }

            // Payment - skip if zero or negative
            if ($eventAmount <= 0.0000001) {
                continue;
            }

            $remainingPayment = $eventAmount;

            // Avval deficit'ni qoplash
            if ($deficit > 0.0000001) {
                $offset = min($remainingPayment, $deficit);
                $deficit -= $offset;
                $remainingPayment -= $offset;

                if ($remainingPayment <= 0.0000001) {
                    continue; // Fully consumed by deficit
                }
            }

            // Order'larga taqsimlash (FIFO)
            foreach ($orders as $order) {
                // Skip if order is not in same currency
                if ($order->currency_id != $currencyId) {
                    continue;
                }

                $needAmount = $this->calculateOrderNeed($order, $allocatedByOrder[$order->id]);
                if ($needAmount <= 0.0000001) {
                    continue;
                }

                $applyAmount = min($remainingPayment, $needAmount);

                // Skip if apply amount is too small
                if ($applyAmount <= 0.0000001) {
                    continue;
                }

                // Allocation yaratish
                $this->createAllocation([
                    'payment_id' => $event['payment_id'] ?? null,
                    'order_id' => $order->id,
                    'customer_id' => $customerId,
                    'amount' => $applyAmount,
                    'amount_in_order_currency' => $applyAmount,
                    'currency_id' => $currencyId,
                    'exchange_rate' => 1.0,
                    'allocation_date' => $event['date'] ?? now(),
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
        // 1. Calculate deficits by currency from order changes
        $deficitByCurrency = $this->calculateDeficitsByCurrency($orders);

        // 2. Get all payments and changes for cross-currency processing
        // Include payments where customer_id is null but order has this customer
        $payments = OrderPayment::where(function ($query) use ($customerId) {
                $query->where('customer_id', $customerId)
                    ->orWhere(function ($q) use ($customerId) {
                        $q->whereNull('customer_id')
                          ->whereHas('order', function ($orderQuery) use ($customerId) {
                              $orderQuery->where('customer_id', $customerId);
                          });
                    });
            })
            ->whereNull('deleted_at')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($payments as $payment) {
            // Skip if payment amount is zero or negative
            if ($payment->amount <= 0) {
                continue;
            }

            // Already allocated amount
            $alreadyAllocated = $this->getAllocatedAmountForPayment($payment->id);
            $remainingPayment = $payment->amount - $alreadyAllocated;

            if ($remainingPayment <= 0.0000001) {
                continue;
            }

            // First, try to cover deficits in payment's currency
            if (isset($deficitByCurrency[$payment->currency_id]) && $deficitByCurrency[$payment->currency_id] > 0) {
                $deficitToCover = min($remainingPayment, $deficitByCurrency[$payment->currency_id]);
                $deficitByCurrency[$payment->currency_id] -= $deficitToCover;
                $remainingPayment -= $deficitToCover;

                if ($remainingPayment <= 0.0000001) {
                    continue;
                }
            }

            foreach ($orders as $order) {
                // Skip same currency (already handled in processPaymentsForCurrency)
                // IMPORTANT: If payment is not linked to a specific order,
                // it should ONLY be allocated to orders with the same currency
                if ($payment->currency_id == $order->currency_id) {
                    continue;  // Same currency payments are handled in processPaymentsForCurrency
                }

                // If payment is unlinked (no order_id), do NOT allow cross-currency allocation
                if (!$payment->order_id) {
                    continue;  // Unlinked payments should only go to same currency orders
                }

                $needAmount = $this->calculateOrderNeed($order, $allocatedByOrder[$order->id]);
                if ($needAmount <= 0.0000001) {
                    continue;
                }

                // Check if remainingPayment is still positive
                if ($remainingPayment <= 0.0000001) {
                    break;
                }

                // Convert payment to order currency
                $convertedAmount = $this->currencyRateService->convert(
                    $remainingPayment,
                    $payment->currency_id,
                    $order->currency_id,
                    $payment->date->format('Y-m-d')
                );

                // Skip if conversion resulted in zero or negative
                if ($convertedAmount <= 0) {
                    continue;
                }

                $applyAmount = min($convertedAmount, $needAmount);
                $applyAmountInPaymentCurrency = ($applyAmount / $convertedAmount) * $remainingPayment;

                // Create allocation
                $this->createAllocation([
                    'payment_id' => $payment->id,
                    'order_id' => $order->id,
                    'customer_id' => $customerId,
                    'amount' => $applyAmountInPaymentCurrency,
                    'amount_in_order_currency' => $applyAmount,
                    'currency_id' => $payment->currency_id,
                    'exchange_rate' => ($remainingPayment > 0) ? $convertedAmount / $remainingPayment : 1.0,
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
     * Calculate deficits by currency from order changes
     */
    protected function calculateDeficitsByCurrency(Collection $orders): array
    {
        $deficitByCurrency = [];

        foreach ($orders as $order) {
            foreach ($order->changes as $change) {
                $currencyId = $change->currency_id;
                $amount = (float)($change->amount ?? 0);

                if ($amount > 0) {
                    if (!isset($deficitByCurrency[$currencyId])) {
                        $deficitByCurrency[$currencyId] = 0.0;
                    }
                    $deficitByCurrency[$currencyId] += $amount;
                }
            }
        }

        return $deficitByCurrency;
    }

    /**
     * Order uchun qancha to'lov kerakligini hisoblash
     */
    protected function calculateOrderNeed(Order $order, float $allocated): float
    {
        // Validate order has valid total amount
        if (!$order || !is_object($order)) {
            return 0.0;
        }

        $total = $this->orderService->calculateTotalAmount($order);
        $discount = (float)($order->discount ?? 0);

        // Ensure values are not negative
        if ($total < 0 || $discount < 0 || $allocated < 0) {
            return 0.0;
        }

        $need = $total - $discount - $allocated;
        return $need > 0.0000001 ? $need : 0.0;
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
            ->with(['items', 'payments', 'changes'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();
    }

    /**
     * Allocation yaratish
     */
    public function createAllocation(array $data): ?PaymentAllocation
    {
        // Validate required fields
        if (empty($data['order_id']) || empty($data['customer_id']) || empty($data['amount'])) {
            return null;
        }

        // Validate amount is positive
        if ($data['amount'] <= 0 || ($data['amount_in_order_currency'] ?? 0) <= 0) {
            return null;
        }

        // Set defaults for optional fields
        $data['exchange_rate'] = $data['exchange_rate'] ?? 1.0;
        $data['allocation_date'] = $data['allocation_date'] ?? now();
        $data['allocation_type'] = $data['allocation_type'] ?? 'payment';
        $data['created_by'] = $data['created_by'] ?? auth()->id();

        try {
            return PaymentAllocation::create($data);
        } catch (\Exception $e) {
            // Log error but don't throw to prevent transaction rollback
            \Log::error('Failed to create payment allocation', [
                'data' => $data,
                'error' => $e->getMessage()
            ]);
            return null;
        }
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
