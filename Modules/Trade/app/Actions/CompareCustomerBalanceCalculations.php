<?php

namespace Modules\Trade\Actions;

use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsAction;
use Modules\Trade\Models\Customer;
use Modules\Trade\Services\DebtLedgerService;

class CompareCustomerBalanceCalculations
{
    use AsAction;

    /**
     * Console command signature
     */
    public string $commandSignature = 'trade:compare-customer-balance
                            {customerId? : Customer ID to compare}
                            {--all : Compare all customers}';

    /**
     * Console command description
     */
    public string $commandDescription = 'Compare customer balance between direct calculation and service calculation';

    /**
     * Compare balances for a customer using both methods
     *
     * @param int $customerId
     * @return array
     */
    public function handle(int $customerId): array
    {
        // 1. Direct calculation
        $directBalances = app(CalculateCustomerBalanceDirectly::class)->handle($customerId);

        // 2. Service calculation (from debt_ledgers)
        $serviceBalances = $this->getServiceBalances($customerId);

        // 3. Compare results
        $comparison = $this->compareBalances($directBalances, $serviceBalances);

        return [
            'customer_id' => $customerId,
            'direct' => $directBalances,
            'service' => $serviceBalances,
            'comparison' => $comparison
        ];
    }

    /**
     * Get balances from debt_ledgers (service calculation)
     */
    private function getServiceBalances(int $customerId): array
    {
        $balances = [];

        // Get latest balance for each currency from debt_ledgers
        $ledgerBalances = DB::table('debt_ledgers')
            ->select('currency_id', 'balance', 'date')
            ->where('customer_id', $customerId)
            ->whereIn('id', function ($query) use ($customerId) {
                $query->select(DB::raw('MAX(id)'))
                    ->from('debt_ledgers')
                    ->where('customer_id', $customerId)
                    ->groupBy('currency_id');
            })
            ->get();

        foreach ($ledgerBalances as $ledger) {
            $currencyCode = DB::table('currencies')
                ->where('id', $ledger->currency_id)
                ->value('code') ?? "Currency_{$ledger->currency_id}";

            $balances[$currencyCode] = [
                'currency_id' => $ledger->currency_id,
                'currency_code' => $currencyCode,
                'balance' => (float)$ledger->balance,
                'last_date' => $ledger->date,
                'status' => $ledger->balance > 0 ? 'debt' : ($ledger->balance < 0 ? 'credit' : 'zero')
            ];
        }

        return $balances;
    }

    /**
     * Compare direct and service balances
     */
    private function compareBalances(array $directBalances, array $serviceBalances): array
    {
        $comparison = [
            'match' => true,
            'differences' => [],
            'missing_in_service' => [],
            'missing_in_direct' => []
        ];

        // Check each currency in direct calculation
        foreach ($directBalances as $currency => $directData) {
            if (isset($serviceBalances[$currency])) {
                $directBalance = $directData['final_balance'];
                $serviceBalance = $serviceBalances[$currency]['balance'];
                $difference = abs($directBalance - $serviceBalance);

                if ($difference > 0.01) { // Allow small rounding difference
                    $comparison['match'] = false;
                    $comparison['differences'][$currency] = [
                        'direct' => $directBalance,
                        'service' => $serviceBalance,
                        'difference' => $directBalance - $serviceBalance,
                        'percentage' => $serviceBalance != 0
                            ? round((($directBalance - $serviceBalance) / abs($serviceBalance)) * 100, 2)
                            : 100
                    ];
                }
            } else {
                $comparison['match'] = false;
                $comparison['missing_in_service'][$currency] = $directData['final_balance'];
            }
        }

        // Check for currencies in service but not in direct
        foreach ($serviceBalances as $currency => $serviceData) {
            if (!isset($directBalances[$currency])) {
                $comparison['match'] = false;
                $comparison['missing_in_direct'][$currency] = $serviceData['balance'];
            }
        }

        return $comparison;
    }

    /**
     * Handle console command
     */
    public function asCommand($command): void
    {
        if ($command->option('all')) {
            $this->compareAllCustomers($command);
            return;
        }

        $customerId = $command->argument('customerId');

        if (!$customerId) {
            $command->error("Please provide a customer ID or use --all flag to compare all customers");
            $command->info("Usage:");
            $command->info("  php artisan trade:compare-customer-balance <customerId>");
            $command->info("  php artisan trade:compare-customer-balance --all");
            return;
        }

        $customerId = (int)$customerId;

        // Check if customer exists
        $customer = Customer::find($customerId);
        if (!$customer) {
            $command->error("Customer #{$customerId} not found!");
            return;
        }

        $command->info("Comparing balances for: {$customer->name} (#{$customerId})");
        $command->info(str_repeat('=', 80));

        $result = $this->handle($customerId);

        // Display direct calculation results
        if (!empty($result['direct'])) {
            $command->info("\n📊 DIRECT CALCULATION (from database):");
            $command->info(str_repeat('-', 40));
            foreach ($result['direct'] as $currency => $data) {
                $command->line("  {$currency}:");
                $command->line("    Opening:    " . number_format($data['opening_balance'], 2));
                $command->line("    Orders:     " . number_format($data['total_orders'], 2));
                if (isset($data['total_discount']) && $data['total_discount'] > 0) {
                    $command->line("    Discount:   -" . number_format($data['total_discount'], 2));
                }
                $command->line("    Payments:   -" . number_format($data['total_payments'], 2));
                $command->line("    Changes:    " . number_format($data['total_changes'], 2));
                $command->line("    BALANCE:    " . number_format($data['final_balance'], 2) . " ({$data['status']})");
            }
        } else {
            $command->warn("\n📊 DIRECT CALCULATION: No transactions found");
        }

        // Display service calculation results
        if (!empty($result['service'])) {
            $command->info("\n💼 SERVICE CALCULATION (from debt_ledgers):");
            $command->info(str_repeat('-', 40));
            foreach ($result['service'] as $currency => $data) {
                $command->line("  {$currency}:");
                $command->line("    Balance:    " . number_format($data['balance'], 2) . " ({$data['status']})");
                $command->line("    Last Date:  {$data['last_date']}");
            }
        } else {
            $command->warn("\n💼 SERVICE CALCULATION: No debt ledgers found");
        }

        // Display comparison
        $command->info("\n🔍 COMPARISON RESULT:");
        $command->info(str_repeat('-', 40));

        if ($result['comparison']['match']) {
            $command->info("✅ BALANCES MATCH PERFECTLY!");
        } else {
            $command->error("❌ BALANCES DO NOT MATCH!");

            if (!empty($result['comparison']['differences'])) {
                $command->error("\n⚠️  Differences found:");
                foreach ($result['comparison']['differences'] as $currency => $diff) {
                    $command->line("  {$currency}:");
                    $command->line("    Direct:     " . number_format($diff['direct'], 2));
                    $command->line("    Service:    " . number_format($diff['service'], 2));
                    $command->error("    Difference: " . number_format($diff['difference'], 2) . " ({$diff['percentage']}%)");
                }
            }

            if (!empty($result['comparison']['missing_in_service'])) {
                $command->error("\n⚠️  Missing in service (debt_ledgers):");
                foreach ($result['comparison']['missing_in_service'] as $currency => $balance) {
                    $command->line("  {$currency}: " . number_format($balance, 2));
                }
            }

            if (!empty($result['comparison']['missing_in_direct'])) {
                $command->error("\n⚠️  Missing in direct calculation:");
                foreach ($result['comparison']['missing_in_direct'] as $currency => $balance) {
                    $command->line("  {$currency}: " . number_format($balance, 2));
                }
            }
        }

        $command->info("\n" . str_repeat('=', 80));
    }

    /**
     * Compare all customers
     */
    private function compareAllCustomers($command): void
    {
        $command->info("Comparing balances for ALL customers...");
        $command->info(str_repeat('=', 80));

        $customers = Customer::orderBy('id')->get(['id', 'name']);

        $totalCustomers = $customers->count();
        $matchingCustomers = 0;
        $mismatchedCustomers = [];

        $command->info("Processing {$totalCustomers} customers...\n");

        foreach ($customers as $index => $customer) {
            $progress = $index + 1;
            $command->info("[{$progress}/{$totalCustomers}] Checking {$customer->name} (#{$customer->id})...");

            $result = $this->handle($customer->id);

            if ($result['comparison']['match']) {
                $matchingCustomers++;
                $command->line("  ✅ Match");
            } else {
                $mismatchedCustomers[] = [
                    'id' => $customer->id,
                    'name' => $customer->name,
                    'comparison' => $result['comparison']
                ];
                $command->error("  ❌ Mismatch");
            }
        }

        $command->newLine();

        // Display summary
        $command->info("SUMMARY:");
        $command->info(str_repeat('-', 40));
        $command->info("Total Customers: {$totalCustomers}");
        $command->info("✅ Matching: {$matchingCustomers}");
        $command->error("❌ Mismatched: " . count($mismatchedCustomers));

        if (!empty($mismatchedCustomers)) {
            $command->newLine();
            $command->error("MISMATCHED CUSTOMERS:");
            $command->info(str_repeat('-', 40));

            $headers = ['ID', 'Name', 'Currency', 'Direct', 'Service', 'Difference'];
            $rows = [];

            foreach ($mismatchedCustomers as $mismatch) {
                foreach ($mismatch['comparison']['differences'] as $currency => $diff) {
                    $rows[] = [
                        $mismatch['id'],
                        $mismatch['name'],
                        $currency,
                        number_format($diff['direct'], 2),
                        number_format($diff['service'], 2),
                        number_format($diff['difference'], 2)
                    ];
                }
            }

            $command->table($headers, $rows);
        }

        $accuracy = $totalCustomers > 0
            ? round(($matchingCustomers / $totalCustomers) * 100, 2)
            : 0;

        $command->newLine();
        $command->info("Accuracy: {$accuracy}%");
        $command->info(str_repeat('=', 80));
    }
}