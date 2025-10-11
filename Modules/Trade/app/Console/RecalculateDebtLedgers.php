<?php

namespace Modules\Trade\Console;

use Illuminate\Console\Command;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;

class RecalculateDebtLedgers extends Command
{
    protected $signature = 'trade:recalculate-debt-ledgers';

    protected $description = 'Recalculate all debt ledgers and order payment statuses';

    public function handle(): int
    {
        $this->info('Starting recalculation of debt ledgers...');

        // Clear all existing debt ledgers
        $this->info('Clearing existing debt ledgers...');
        DebtLedger::query()->delete();

        // Get all customers
        $customers = Customer::all();
        $this->info("Processing {$customers->count()} customers...");

        $progressBar = $this->output->createProgressBar($customers->count());
        $progressBar->start();

        foreach ($customers as $customer) {
            $this->recalculateCustomerDebts($customer);
            $progressBar->advance();
        }

        $progressBar->finish();
        $this->newLine(2);
        $this->info('Debt ledgers recalculation completed successfully!');

        return self::SUCCESS;
    }

    private function recalculateCustomerDebts(Customer $customer): void
    {
        // Get all orders and payments for this customer, ordered by date
        $orders = $customer->orders()->orderBy('date')->orderBy('id')->get();
        $payments = $customer->payments()->orderBy('date')->orderBy('id')->get();

        // Group by currency
        $currencies = $orders->pluck('currency_id')
            ->merge($payments->pluck('currency_id'))
            ->unique();

        foreach ($currencies as $currencyId) {
            $balance = 0;

            // Get orders and payments for this currency
            $currencyOrders = $orders->where('currency_id', $currencyId);
            $currencyPayments = $payments->where('currency_id', $currencyId);

            // Merge and sort by date
            $transactions = collect();

            foreach ($currencyOrders as $order) {
                // Calculate total amount
                $totalAmount = $order->items->sum(fn($item) => $item->amount * $item->price);

                $transactions->push([
                    'date' => $order->date,
                    'type' => 'order',
                    'model' => $order,
                    'amount' => $totalAmount,
                ]);

                // Update order
                $order->updateQuietly([
                    'total_amount' => $totalAmount,
                    'paid_amount' => 0,
                    'remaining_amount' => $totalAmount,
                    'payment_status' => 'unpaid',
                ]);
            }

            foreach ($currencyPayments as $payment) {
                $transactions->push([
                    'date' => $payment->date,
                    'type' => 'payment',
                    'model' => $payment,
                    'amount' => $payment->amount,
                ]);
            }

            // Sort by date and id
            $transactions = $transactions->sortBy([
                ['date', 'asc'],
                fn($a, $b) => $a['model']->id <=> $b['model']->id,
            ]);

            // Process transactions
            foreach ($transactions as $transaction) {
                if ($transaction['type'] === 'order') {
                    $order = $transaction['model'];
                    $balance += $transaction['amount'];

                    DebtLedger::create([
                        'customer_id' => $customer->id,
                        'order_id' => $order->id,
                        'date' => $order->date,
                        'type' => 'debit',
                        'amount' => $transaction['amount'],
                        'balance' => $balance,
                        'currency_id' => $currencyId,
                        'description' => "Order #{$order->id}",
                    ]);
                } else {
                    $payment = $transaction['model'];
                    $balance -= $transaction['amount'];

                    DebtLedger::create([
                        'customer_id' => $customer->id,
                        'payment_id' => $payment->id,
                        'order_id' => $payment->order_id,
                        'date' => $payment->date,
                        'type' => 'credit',
                        'amount' => $transaction['amount'],
                        'balance' => $balance,
                        'currency_id' => $currencyId,
                        'description' => $payment->note ?? "Payment #{$payment->id}",
                    ]);

                    // Update order payment status if linked
                    if ($payment->order_id) {
                        $order = Order::find($payment->order_id);
                        if ($order && $order->currency_id === $currencyId) {
                            $order->paid_amount += $payment->amount;
                            $order->updatePaymentStatus();
                        }
                    }
                }
            }
        }
    }
}
