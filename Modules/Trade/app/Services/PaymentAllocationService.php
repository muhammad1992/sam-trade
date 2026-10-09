<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\PaymentAllocation;

class PaymentAllocationService
{
    private const MINOR_UNITS = 100;

    public function __construct(
        protected OrderService $orderService
    ) {}

    /**
     * Mijozning taqsimotini va sotuvlarining paid_amount / remaining_amount / payment_status'ini to'liq qayta quradi.
     *
     * Pul tomoni mijozning qarz daftari yozuvlaridan olinadi, shuning uchun bu metod
     * qarz daftari qayta hisoblangandan keyin chaqiriladi. Har valyuta alohida hisoblanadi:
     * sotuvga bog'langan to'lov avval o'z sotuvini yopadi, qolgan barcha pul (mijoz hisobi)
     * ochiq sotuvlarni eng eskisidan boshlab yopadi.
     */
    public function rebuildForCustomer(int $customerId): void
    {
        $orders = Order::query()
            ->where('customer_id', $customerId)
            ->orderBy('date')
            ->orderBy('id')
            ->get(['id', 'date', 'currency_id', 'total_amount', 'discount', 'paid_amount', 'remaining_amount', 'payment_status']);

        $ledgerEntries = DebtLedger::query()
            ->where('customer_id', $customerId)
            ->where(function ($query) {
                $query->whereIn('reference_type', ['payment', 'change'])
                    ->orWhere(fn ($query) => $query->where('is_opening_balance', true)->where('type', 'credit'));
            })
            ->get(['order_id', 'payment_id', 'date', 'amount', 'currency_id', 'is_opening_balance', 'reference_type']);

        $allocations = [];
        $paidByOrder = [];

        foreach ($orders->groupBy('currency_id') as $currencyId => $currencyOrders) {
            $result = $this->allocateCurrency((int) $currencyId, $currencyOrders, $ledgerEntries->where('currency_id', $currencyId));

            $allocations = [...$allocations, ...$result['allocations']];
            $paidByOrder += $result['paid'];
        }

        DB::transaction(function () use ($customerId, $orders, $allocations, $paidByOrder) {
            $this->replaceAllocations($customerId, $allocations);
            $this->updateOrders($orders, $paidByOrder);
        });
    }

    /**
     * Bitta valyutadagi sotuvlarga shu valyutadagi pulni taqsimlaydi.
     *
     * @param  Collection<int, Order>  $orders  sana va id bo'yicha tartiblangan
     * @param  Collection<int, DebtLedger>  $ledgerEntries
     * @return array{
     *     allocations: list<array{payment_id: int|null, order_id: int, amount: int, currency_id: int, date: string}>,
     *     paid: array<int, int>
     * }
     */
    protected function allocateCurrency(int $currencyId, Collection $orders, Collection $ledgerEntries): array
    {
        $changes = [];
        foreach ($ledgerEntries->where('reference_type', 'change')->whereNotNull('order_id') as $entry) {
            $changes[$entry->order_id] = ($changes[$entry->order_id] ?? 0) + $this->toMinor($entry->amount);
        }

        $needs = [];
        $orderDates = [];
        foreach ($orders as $order) {
            $needs[$order->id] = max($this->netAmount($order), 0) + ($changes[$order->id] ?? 0);
            $orderDates[$order->id] = $order->date->toDateString();
        }

        $money = $ledgerEntries
            ->where('reference_type', '!=', 'change')
            ->sortBy([
                ['date', 'asc'],
                ['is_opening_balance', 'desc'],
                ['payment_id', 'asc'],
            ]);

        $allocations = [];
        $allocated = [];
        $allocate = function (?int $paymentId, int $orderId, int $amount, string $date) use (&$allocations, &$allocated, &$needs, $orderDates, $currencyId): void {
            $needs[$orderId] -= $amount;
            $allocated[$orderId] = ($allocated[$orderId] ?? 0) + $amount;
            $allocations[] = [
                'payment_id' => $paymentId,
                'order_id' => $orderId,
                'amount' => $amount,
                'currency_id' => $currencyId,
                'date' => max($date, $orderDates[$orderId]),
            ];
        };

        $customerAccount = [];
        foreach ($money as $entry) {
            $amount = $this->toMinor($entry->amount);
            $date = $entry->date->toDateString();

            if ($entry->order_id !== null && isset($needs[$entry->order_id])) {
                $ownShare = min($amount, max($needs[$entry->order_id], 0));
                if ($ownShare > 0) {
                    $allocate($entry->payment_id, $entry->order_id, $ownShare, $date);
                    $amount -= $ownShare;
                }
            }

            if ($amount > 0) {
                $customerAccount[] = ['payment_id' => $entry->payment_id, 'date' => $date, 'amount' => $amount];
            }
        }

        $source = array_shift($customerAccount);
        foreach ($orders as $order) {
            while ($source !== null && $needs[$order->id] > 0) {
                $share = min($source['amount'], $needs[$order->id]);
                $allocate($source['payment_id'], $order->id, $share, $source['date']);
                $source['amount'] -= $share;

                if ($source['amount'] === 0) {
                    $source = array_shift($customerAccount);
                }
            }
        }

        $paid = [];
        foreach ($orders as $order) {
            $paid[$order->id] = ($allocated[$order->id] ?? 0) - ($changes[$order->id] ?? 0);
        }

        return ['allocations' => $allocations, 'paid' => $paid];
    }

    /**
     * @param  list<array{payment_id: int|null, order_id: int, amount: int, currency_id: int, date: string}>  $allocations
     */
    protected function replaceAllocations(int $customerId, array $allocations): void
    {
        PaymentAllocation::query()->where('customer_id', $customerId)->forceDelete();

        $now = now();
        $rows = array_map(fn (array $allocation): array => [
            'customer_id' => $customerId,
            'payment_id' => $allocation['payment_id'],
            'order_id' => $allocation['order_id'],
            'amount' => $this->fromMinor($allocation['amount']),
            'amount_in_order_currency' => $this->fromMinor($allocation['amount']),
            'currency_id' => $allocation['currency_id'],
            'allocation_date' => $allocation['date'],
            'allocation_type' => $allocation['payment_id'] === null ? 'credit' : 'payment',
            'created_at' => $now,
            'updated_at' => $now,
        ], $allocations);

        foreach (array_chunk($rows, 500) as $chunk) {
            PaymentAllocation::query()->insert($chunk);
        }
    }

    /**
     * @param  Collection<int, Order>  $orders
     * @param  array<int, int>  $paidByOrder  order_id => to'langan summa (tiyinlarda)
     */
    protected function updateOrders(Collection $orders, array $paidByOrder): void
    {
        foreach ($orders as $order) {
            $paid = $paidByOrder[$order->id];

            $order->paid_amount = $this->fromMinor($paid);
            $order->remaining_amount = $this->fromMinor($this->netAmount($order) - $paid);
            $order->payment_status = $this->orderService->determinePaymentStatus($order);

            if ($order->isDirty()) {
                Order::query()->whereKey($order->id)->toBase()->update($order->getDirty());
            }
        }
    }

    protected function netAmount(Order $order): int
    {
        return $this->toMinor($order->total_amount) - $this->toMinor($order->discount);
    }

    protected function toMinor(float|string|null $amount): int
    {
        return (int) round((float) $amount * self::MINOR_UNITS);
    }

    protected function fromMinor(int $amount): float
    {
        return $amount / self::MINOR_UNITS;
    }
}
