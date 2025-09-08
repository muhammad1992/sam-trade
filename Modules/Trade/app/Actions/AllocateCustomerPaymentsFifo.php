<?php

namespace Modules\Trade\Actions;

use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Filament\Resources\OrderResource\Schemas\OrderForm;
use Modules\Trade\Models\Order;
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
     */
    protected function processCustomer(int $customerId): void
    {
        // Load customer's non-deleted orders with items and payments
        /** @var Collection<int, Order> $orders */
        $orders = Order::query()
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->with(['items', 'payments'])
            ->orderBy('date')
            ->orderBy('id')
            ->get();

        if ($orders->isEmpty()) {
            return;
        }

        // Collect all payments across these orders (treat as customer-level funds)
        /** @var Collection<int, OrderPayment> $payments */
        $payments = $orders->flatMap(fn(Order $o) => $o->payments)->sortBy([
            ['date', 'asc'],
            ['id', 'asc'],
        ])->values();

        // Prepare allocation state per order
        $allocatedByOrder = [];
        foreach ($orders as $order) {
            $allocatedByOrder[$order->id] = 0.0;
        }

        // Function to get remaining need for an order
        $need = function (Order $order, float $allocated): float {
            $summa = (float) $order->summa;
            $discount = (float) $order->discount;
            $need = $summa - $discount - $allocated;
            return $need > 0 ? $need : 0.0;
        };

        // Allocate each payment to earliest orders
        foreach ($payments as $payment) {
            $remainingPaymentBase = (float) ($payment->amount ?? 0);
            if ($remainingPaymentBase <= 0) {
                continue;
            }

            foreach ($orders as $order) {
                $needAmount = $need($order, $allocatedByOrder[$order->id]);
                if ($needAmount <= 0) {
                    continue; // order already fully covered
                }

                // Convert remaining payment to the order currency at payment date
                $convertedAvailable = OrderForm::convertPrice(
                    $remainingPaymentBase,
                    $payment->currency_id,
                    $order->currency_id,
                    $payment->date->format('Y-m-d')
                );

                if ($convertedAvailable <= 0) {
                    continue;
                }

                // Apply min(available, need) in order currency
                $applyInOrderCurrency = min($convertedAvailable, $needAmount);

                // We need to reduce the remainingPaymentBase accordingly: convert back the applied portion to payment currency
                // to maintain conservation across different order currencies.
                $appliedBackToPaymentCurrency = OrderForm::convertPrice(
                    $applyInOrderCurrency,
                    $order->currency_id,
                    $payment->currency_id,
                    $payment->date->format('Y-m-d')
                );

                $allocatedByOrder[$order->id] += $applyInOrderCurrency;
                $remainingPaymentBase -= $appliedBackToPaymentCurrency;

                if ($remainingPaymentBase <= 0.0000001) {
                    break; // this payment fully used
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
