<?php

namespace Modules\Trade\Services;

use Illuminate\Support\Collection;
use Modules\Cash\Models\Currency;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;

class ReconciliationService
{
    public function generate(Customer $customer, string $start, string $end): array
    {
        $query = $customer->debtLedgers();
        $openingAmounts = (clone $query)->where('date', '<', $start)
            ->selectRaw("currency_id, SUM(CASE WHEN type = 'debit' THEN amount ELSE -amount END) AS total")
            ->groupBy('currency_id')->pluck('total', 'currency_id');
        $entries = (clone $query)->whereBetween('date', [$start, $end])
            ->with(['order.items.item', 'payment.cashbox'])
            ->orderBy('date')->orderBy('id')->get();
        $currencies = Currency::query()
            ->whereIn('id', $openingAmounts->keys()->merge($entries->pluck('currency_id'))->unique())
            ->orderBy('id')->get()->keyBy('id');
        $summaries = [];
        $rows = [];

        foreach ($currencies as $currency) {
            $opening = (int) round((float) $openingAmounts->get($currency->id, 0) * 100);
            $summaries[$currency->id] = [
                'currency' => $currency->only(['id', 'name', 'code']),
                'opening' => $opening,
                'sales' => 0,
                'payments' => 0,
                'debit' => 0,
                'credit' => 0,
                'closing' => $opening,
            ];
            $rows[] = [
                'id' => 'opening-'.$currency->id,
                'date' => $start,
                'kind' => 'opening',
                'label' => 'Остаток',
                'document' => '—',
                'description' => 'Сальдо на начало периода',
                'currency_id' => $currency->id,
                'currency_code' => $currency->code,
                'amount' => null,
                'balance' => $opening / 100,
            ];
        }

        foreach ($entries as $entry) {
            $amount = (int) round((float) $entry->amount * 100);
            $signedAmount = $entry->type === 'debit' ? $amount : -$amount;
            $kind = $entry->is_opening_balance ? 'opening' : $entry->reference_type;
            $summary = $summaries[$entry->currency_id];
            $summary['closing'] += $signedAmount;
            $summary['debit'] += $entry->type === 'debit' ? $amount : 0;
            $summary['credit'] += $entry->type === 'credit' ? $amount : 0;
            $summary['sales'] += $kind === 'order' ? $signedAmount : 0;
            $summary['payments'] += $kind === 'payment' ? -$signedAmount : 0;
            $summaries[$entry->currency_id] = $summary;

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
                    'payment' => $entry->payment?->cashbox?->name ?? '',
                    'change' => '',
                    default => $entry->description ?: '—',
                },
                'currency_id' => $entry->currency_id,
                'currency_code' => $summary['currency']['code'],
                'amount' => $signedAmount / 100,
                'balance' => $summary['closing'] / 100,
            ];
        }

        foreach ($summaries as $currencyId => $summary) {
            $summary['customer_debt'] = max(0, $summary['closing']);
            $summary['our_debt'] = max(0, -$summary['closing']);
            foreach (['opening', 'sales', 'payments', 'debit', 'credit', 'closing', 'customer_debt', 'our_debt'] as $field) {
                $summary[$field] /= 100;
            }
            $summaries[$currencyId] = $summary;
        }

        return [
            'customer' => $customer->only(['id', 'name', 'inn', 'address']),
            'start' => $start,
            'end' => $end,
            'rows' => $rows,
            'summaries' => array_values($summaries),
        ];
    }

    private function saleDescription(DebtLedger $entry): string
    {
        return $entry->order?->items->sortBy('id')->groupBy('item_id')
            ->map(function (Collection $items): string {
                $name = $items->first()->item?->name ?? 'Товар № '.$items->first()->item_id;
                $quantity = rtrim(rtrim(number_format($items->sum('amount'), 2, ',', ' '), '0'), ',');

                return $name.' × '.$quantity.' шт';
            })->implode("\n") ?: '—';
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
