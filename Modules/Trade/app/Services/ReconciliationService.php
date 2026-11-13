<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Collection;
use Modules\Cash\Models\Currency;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;

class ReconciliationService
{
    public function generate(Customer $customer, Currency $currency, string $start, string $end): array
    {
        $query = $customer->debtLedgers()->where('currency_id', $currency->id);
        $opening = (int) round((float) (clone $query)->where('date', '<', $start)
            ->selectRaw("COALESCE(SUM(CASE WHEN type = 'debit' THEN amount ELSE -amount END), 0) AS total")
            ->value('total') * 100);
        $balance = $opening;
        $debit = $credit = $sales = $payments = 0;
        $rows = [[
            'id' => 'opening',
            'date' => $start,
            'kind' => 'opening',
            'label' => 'Остаток',
            'document' => '—',
            'description' => 'Сальдо на начало периода',
            'amount' => null,
            'balance' => $opening / 100,
        ]];

        $entries = (clone $query)->whereBetween('date', [$start, $end])
            ->with('order.items.item')
            ->orderBy('date')->orderBy('id')->get();

        foreach ($entries as $entry) {
            $amount = (int) round((float) $entry->amount * 100);
            $signedAmount = $entry->type === 'debit' ? $amount : -$amount;
            $balance += $signedAmount;
            $debit += $entry->type === 'debit' ? $amount : 0;
            $credit += $entry->type === 'credit' ? $amount : 0;
            $kind = $entry->is_opening_balance ? 'opening' : $entry->reference_type;
            $sales += $kind === 'order' ? $signedAmount : 0;
            $payments += $kind === 'payment' ? -$signedAmount : 0;

            $rows[] = [
                'id' => (string) $entry->id,
                'date' => $entry->date->toDateString(),
                'kind' => $kind,
                'label' => match ($kind) {
                    'order' => 'Продажа',
                    'payment' => 'Оплата',
                    'opening' => 'Начальный баланс',
                    'change' => 'Сдача',
                    default => 'Корректировка',
                },
                'document' => $this->document($entry),
                'description' => match ($kind) {
                    'order' => $this->saleDescription($entry),
                    'payment', 'change' => '',
                    default => $entry->description ?: '—',
                },
                'amount' => $signedAmount / 100,
                'balance' => $balance / 100,
            ];
        }

        return [
            'customer' => $customer->only(['id', 'name', 'inn', 'address']),
            'currency' => $currency->only(['id', 'name', 'code']),
            'start' => $start,
            'end' => $end,
            'rows' => $rows,
            'summary' => [
                'opening' => $opening / 100,
                'sales' => $sales / 100,
                'payments' => $payments / 100,
                'debit' => $debit / 100,
                'credit' => $credit / 100,
                'closing' => $balance / 100,
                'customer_debt' => max(0, $balance) / 100,
                'our_debt' => max(0, -$balance) / 100,
            ],
        ];
    }

    private function saleDescription(DebtLedger $entry): string
    {
        return $entry->order?->items->sortBy('id')->groupBy('item_id')
            ->map(function (Collection $items): string {
                $name = $items->first()->item?->name ?? 'Товар № '.$items->first()->item_id;
                $quantity = rtrim(rtrim(number_format($items->sum('amount'), 2, ',', ' '), '0'), ',');

                return $name.' × '.$quantity;
            })->implode(', ') ?: '—';
    }

    private function document(DebtLedger $entry): string
    {
        if ($entry->payment_id) {
            return 'Платёж № '.$entry->payment_id;
        }

        if ($entry->order_id) {
            return 'Заказ № '.$entry->order_id;
        }

        return '—';
    }
}
