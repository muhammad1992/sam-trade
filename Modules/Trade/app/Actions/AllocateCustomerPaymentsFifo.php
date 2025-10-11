<?php

namespace Modules\Trade\Actions;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Models\PaymentAllocation;
use Modules\Trade\Services\OrderService;
use Modules\Cash\Services\CurrencyRateService;
use Illuminate\Support\Facades\DB;

class AllocateCustomerPaymentsFifo
{
    use AsAction;

    protected OrderService $orderService;
    protected CurrencyRateService $currencyRateService;

    public function __construct()
    {
        $this->orderService = app(OrderService::class);
        $this->currencyRateService = app(CurrencyRateService::class);
    }

    /**
     * Handle allocation.
     * If $customerId is null, process all customers that have orders.
     */
    public function handle(?int $customerId = null): void
    {
        if ($customerId) {
            $this->processCustomer($customerId);
            return;
        }

        // Process all customers with existing (non-deleted) orders
        $customerIds = Order::query()
            ->whereNull('deleted_at')
            ->whereNotNull('customer_id')
            ->distinct()
            ->pluck('customer_id');

        foreach ($customerIds as $cid) {
            $this->processCustomer((int) $cid);
        }
    }

    /**
     * Recalculate all orders' debt for a customer by allocating all their payments FIFO to oldest orders.
     * Process FIFO allocation separately for each currency.
     */
    protected function processCustomer(int $customerId): void
    {
        DB::transaction(function () use ($customerId) {
            // 1. Eski allocation'larni o'chirish
            PaymentAllocation::where('customer_id', $customerId)
                ->where('allocation_type', 'payment')
                ->delete();

            // 2. Load customer's non-deleted orders with items and payments
            /** @var Collection<int, Order> $orders */
            $orders = Order::query()
                ->where('customer_id', $customerId)
                ->whereNull('deleted_at')
                ->with(['items', 'payments', 'changes'])
                ->orderBy('date')
                ->orderBy('id')
                ->get();

            if ($orders->isEmpty()) {
                return;
            }

            // 3. Group orders by currency_id
            $ordersByCurrency = $orders->groupBy('currency_id');

            // 4. Prepare allocation state per order
            $allocatedByOrder = [];
            foreach ($orders as $order) {
                $allocatedByOrder[$order->id] = 0.0;
            }

            // 5. Process each currency group separately
            foreach ($ordersByCurrency as $currencyId => $currencyOrders) {
                // Build events only for this currency
                $paymentEvents = $currencyOrders->flatMap(fn(Order $o) => $o->payments
                    ->filter(fn(OrderPayment $p) => $p->currency_id == $currencyId)
                    ->map(function (OrderPayment $p) {
                        return [
                            'type' => 'payment',
                            'id' => $p->id,
                            'date' => $p->date,
                            'currency_id' => $p->currency_id,
                            'amount' => (float) ($p->amount ?? 0),
                            'payment_id' => $p->id,
                        ];
                    }));

                $changeEvents = $currencyOrders->flatMap(fn(Order $o) => $o->changes
                    ->filter(fn(OrderChange $c) => $c->currency_id == $currencyId)
                    ->map(function (OrderChange $c) {
                        return [
                            'type' => 'change',
                            'id' => $c->id,
                            'date' => $c->date,
                            'currency_id' => $c->currency_id,
                            'amount' => (float) ($c->amount ?? 0),
                        ];
                    }));

                $events = $paymentEvents->merge($changeEvents)->sortBy([
                    ['date', 'asc'],
                    ['id', 'asc'],
                ])->values();

                // Function to get remaining need for an order
                $need = function (Order $order, float $allocated): float {
                    // Use service to calculate total amount
                    $total = $this->orderService->calculateTotalAmount($order);
                    $discount = (float) $order->discount;
                    $need = $total - $discount - $allocated;
                    return $need > 0 ? $need : 0.0;
                };

                // Maintain deficit for this currency
                $deficit = 0.0;

                // Process events in order: apply deficits for changes, allocate payments after offsetting deficits
                foreach ($events as $event) {
                    if ($event['type'] === 'change') {
                        $amt = (float) $event['amount'];
                        if ($amt > 0) {
                            $deficit += $amt;
                        }
                        continue;
                    }

                    // payment
                    $remainingPayment = (float) $event['amount'];
                    $paymentId = $event['payment_id'];
                    if ($remainingPayment <= 0) {
                        continue;
                    }

                    // First offset any deficit in this currency
                    if ($deficit > 0) {
                        $offset = min($remainingPayment, $deficit);
                        $deficit -= $offset;
                        $remainingPayment -= $offset;
                    }

                    if ($remainingPayment <= 0) {
                        continue; // fully consumed by deficits
                    }

                    // Allocate to orders with matching currency only (no conversion needed)
                    foreach ($currencyOrders as $order) {
                        $needAmount = $need($order, $allocatedByOrder[$order->id]);
                        if ($needAmount <= 0) {
                            continue; // order already fully covered
                        }

                        // Since both payment and order are in the same currency, no conversion needed
                        $applyAmount = min($remainingPayment, $needAmount);

                        // Create payment allocation record
                        PaymentAllocation::create([
                            'payment_id' => $paymentId,
                            'order_id' => $order->id,
                            'customer_id' => $customerId,
                            'amount' => $applyAmount,
                            'amount_in_order_currency' => $applyAmount, // Same currency
                            'currency_id' => $currencyId,
                            'exchange_rate' => 1.0,
                            'allocation_date' => $event['date'],
                            'allocation_type' => 'payment',
                            'created_by' => auth()->id()
                        ]);

                        $allocatedByOrder[$order->id] += $applyAmount;
                        $remainingPayment -= $applyAmount;

                        if ($remainingPayment <= 0.0000001) {
                            break; // this payment fully used
                        }
                    }
                }
            }

            // 6. Handle cross-currency payments (if any)
            $this->handleCrossCurrencyPayments($customerId, $orders, $allocatedByOrder);

            // 7. Update each order's debt and cached fields
            foreach ($orders as $order) {
                // Allocations allaqachon yaratilgan, endi cache'larni yangilash
                $this->orderService->updateCachedFields($order);
            }
        });
    }

    /**
     * Handle payments in different currencies
     */
    protected function handleCrossCurrencyPayments(int $customerId, Collection $orders, array &$allocatedByOrder): void
    {
        // Get all payments for this customer
        $payments = OrderPayment::where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        foreach ($payments as $payment) {
            // Skip if already fully allocated
            $alreadyAllocated = PaymentAllocation::where('payment_id', $payment->id)->sum('amount');
            $remainingPayment = $payment->amount - $alreadyAllocated;

            if ($remainingPayment <= 0) {
                continue;
            }

            // Try to allocate to orders with different currency
            foreach ($orders as $order) {
                if ($payment->currency_id == $order->currency_id) {
                    continue; // Already handled above
                }

                $total = $this->orderService->calculateTotalAmount($order);
                $discount = (float) $order->discount;
                $allocated = (float) ($allocatedByOrder[$order->id] ?? 0.0);
                $needAmount = $total - $discount - $allocated;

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

                // Calculate how much of the payment was used
                if ($convertedAmount > 0) {
                    $applyAmountInPaymentCurrency = ($applyAmount / $convertedAmount) * $remainingPayment;
                }

                // Create allocation
                PaymentAllocation::create([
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

    public string $commandSignature = 'trade:allocate-customer-payments-fifo {customer_id? : Customer ID. If omitted, all customers will be processed}';

    public string $commandDescription = 'Recalculate order debts by allocating customer payments FIFO to earliest orders';

    public function asCommand(Command $command)
    {
        $customerId = $command->argument('customer_id');
        $customerId = $customerId !== null ? (int) $customerId : null;
        $this->handle($customerId);

        if ($customerId) {
            $command->info("FIFO allocation completed for customer #{$customerId}.");
        } else {
            $command->info('FIFO allocation completed for all customers.');
        }
    }
}