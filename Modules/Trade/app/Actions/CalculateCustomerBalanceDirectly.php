<?php

namespace Modules\Trade\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Customer;

class CalculateCustomerBalanceDirectly
{
    use AsAction;

    /**
     * Console command signature
     */
    public string $commandSignature = 'trade:calculate-customer-balance {customerId : Customer ID}';

    /**
     * Console command description
     */
    public string $commandDescription = 'Calculate customer balance using direct arithmetic (opening + orders - payments + changes) per currency';

    /**
     * Calculate customer balance directly using simple arithmetic
     *
     * @param int $customerId
     * @return array Array of balances by currency
     */
    public function handle(int $customerId): array
    {
        // Get all currencies that customer has transactions in
        $currencies = $this->getCustomerCurrencies($customerId);

        $balances = [];

        foreach ($currencies as $currencyId) {
            $balance = $this->calculateBalanceForCurrency($customerId, $currencyId);

            $currencyCode = DB::table('currencies')
                ->where('id', $currencyId)
                ->value('code') ?? "Currency_{$currencyId}";

            $balances[$currencyCode] = [
                'currency_id' => $currencyId,
                'currency_code' => $currencyCode,
                'opening_balance' => $balance['opening_balance'],
                'total_orders' => $balance['total_orders'],
                'total_discount' => $balance['total_discount'],
                'total_payments' => $balance['total_payments'],
                'total_changes' => $balance['total_changes'],
                'final_balance' => $balance['final_balance'],
                'status' => $balance['final_balance'] > 0 ? 'debt' : ($balance['final_balance'] < 0 ? 'credit' : 'zero')
            ];
        }

        return $balances;
    }

    /**
     * Get all currency IDs that customer has transactions in
     */
    private function getCustomerCurrencies(int $customerId): array
    {
        $currencies = [];

        // From debt ledgers (includes opening balances)
        $ledgerCurrencies = DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->distinct()
            ->pluck('currency_id')
            ->toArray();

        $currencies = array_merge($currencies, $ledgerCurrencies);

        // From orders
        $orderCurrencies = DB::table('orders')
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('currency_id')
            ->toArray();

        $currencies = array_merge($currencies, $orderCurrencies);

        // From payments (direct customer payments)
        $paymentCurrencies = DB::table('order_payments')
            ->where('customer_id', $customerId)
            ->whereNull('deleted_at')
            ->distinct()
            ->pluck('currency_id')
            ->toArray();

        $currencies = array_merge($currencies, $paymentCurrencies);

        return array_unique($currencies);
    }

    /**
     * Calculate balance for specific currency
     */
    private function calculateBalanceForCurrency(int $customerId, int $currencyId): array
    {
        // 1. Opening balance (is_opening_balance = true)
        $openingBalance = DB::table('debt_ledgers')
            ->where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->where('is_opening_balance', true)
            ->selectRaw('
                SUM(CASE WHEN type = \'debit\' THEN amount ELSE -amount END) as balance
            ')
            ->value('balance') ?? 0;

        // 2. Total orders (increases debt) - from orders table
        // Order debt = total_amount - discount
        $orderStats = DB::table('orders')
            ->where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->whereNull('deleted_at')
            ->selectRaw('SUM(total_amount) as total, SUM(COALESCE(discount, 0)) as total_discount')
            ->first();

        $totalOrders = ($orderStats->total ?? 0) - ($orderStats->total_discount ?? 0);

        // 3. Total payments (decreases debt) - from order_payments table
        // Direct payments in the same currency
        $directPayments = DB::table('order_payments')
            ->where('customer_id', $customerId)
            ->where('currency_id', $currencyId)
            ->whereNull('deleted_at')
            ->sum('amount') ?? 0;

        // Cross-currency payments that were allocated to orders in this currency
        // Get from payment_allocations where payment currency differs from allocation currency
        $crossCurrencyPayments = DB::table('payment_allocations as pa')
            ->join('order_payments as op', 'pa.payment_id', '=', 'op.id')
            ->where('pa.customer_id', $customerId)
            ->where('pa.currency_id', $currencyId)  // Allocation in target currency
            ->where('op.currency_id', '!=', $currencyId)  // Payment in different currency
            ->where('pa.allocation_type', 'payment')
            ->whereNull('pa.deleted_at')
            ->sum('pa.amount') ?? 0;

        $totalPayments = $directPayments + $crossCurrencyPayments;

        // 4. Total order changes/refunds (increases debt again) - from order_changes table
        $totalChanges = DB::table('order_changes')
            ->join('orders', 'order_changes.order_id', '=', 'orders.id')
            ->where('orders.customer_id', $customerId)
            ->where('order_changes.currency_id', $currencyId)
            ->whereNull('order_changes.deleted_at')
            ->sum('order_changes.amount') ?? 0;

        // Calculate final balance
        // Formula: Opening Balance + Orders - Payments + Changes
        $finalBalance = $openingBalance + $totalOrders - $totalPayments + $totalChanges;

        return [
            'opening_balance' => round($openingBalance, 2),
            'total_orders' => round($totalOrders, 2),
            'total_discount' => round($orderStats->total_discount ?? 0, 2),
            'total_payments' => round($totalPayments, 2),
            'total_changes' => round($totalChanges, 2),
            'final_balance' => round($finalBalance, 2)
        ];
    }

    /**
     * Handle console command
     */
    public function asCommand($command): void
    {
        $customerId = (int)$command->argument('customerId');

        // Check if customer exists
        $customer = Customer::find($customerId);
        if (!$customer) {
            $command->error("Customer #{$customerId} not found!");
            return;
        }

        $command->info("Calculating balance for customer: {$customer->name} (#{$customerId})");
        $command->info(str_repeat('-', 60));

        $balances = $this->handle($customerId);

        if (empty($balances)) {
            $command->warn("No transactions found for this customer.");
            return;
        }

        foreach ($balances as $currency => $data) {
            $command->info("\n📊 {$currency}:");
            $command->line("  Opening balance:  " . number_format($data['opening_balance'], 2));
            $command->line("  Total orders:    +" . number_format($data['total_orders'], 2));
            if ($data['total_discount'] > 0) {
                $command->line("  Discount:        (" . number_format($data['total_discount'], 2) . ")");
            }
            $command->line("  Total payments:  -" . number_format($data['total_payments'], 2));
            $command->line("  Total refunds:   +" . number_format($data['total_changes'], 2));
            $command->line(str_repeat('-', 40));

            $finalBalance = $data['final_balance'];
            $status = $data['status'];

            if ($status === 'debt') {
                $command->error("  Final balance:    " . number_format($finalBalance, 2) . " (DEBT)");
            } elseif ($status === 'credit') {
                $command->info("  Final balance:    " . number_format($finalBalance, 2) . " (CREDIT)");
            } else {
                $command->line("  Final balance:    " . number_format($finalBalance, 2) . " (ZERO)");
            }
        }

        $command->info("\n" . str_repeat('=', 60));
        $command->info("✓ Calculation completed");
    }
}
