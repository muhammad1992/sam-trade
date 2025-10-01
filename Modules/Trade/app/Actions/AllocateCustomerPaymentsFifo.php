<?php

namespace Modules\Trade\Actions;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Filament\Resources\OrderResource\Schemas\OrderForm;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Models\OrderPayment;

class AllocateCustomerPaymentsFifo
{
    use AsAction;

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
        // Load customer's non-deleted orders with items and payments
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

        // Group orders by currency_id
        $ordersByCurrency = $orders->groupBy('currency_id');

        // Prepare allocation state per order
        $allocatedByOrder = [];
        foreach ($orders as $order) {
            $allocatedByOrder[$order->id] = 0.0;
        }

        // Process each currency group separately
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
                $summa = (float) $order->summa;
                $discount = (float) $order->discount;
                $need = $summa - $discount - $allocated;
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

                    $allocatedByOrder[$order->id] += $applyAmount;
                    $remainingPayment -= $applyAmount;

                    if ($remainingPayment <= 0.0000001) {
                        break; // this payment fully used
                    }
                }
            }
        }

        // Update each order's debt based on allocated amount
        foreach ($orders as $order) {
            $summa = (float) $order->summa;
            $discount = (float) $order->discount;
            $allocated = (float) ($allocatedByOrder[$order->id] ?? 0.0);
            $debt = $summa - $discount - $allocated;
            // Small float tolerance
            if (abs($debt) < 0.0001) {
                $debt = 0.0;
            }
            Order::find($order->id)?->updateQuietly(['debt' => $debt]);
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
