<?php

namespace Modules\Cash\Livewire\Concerns;

use App\Livewire\Concerns\InteractsWithListPeriod;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;

trait ProvidesCashFilters
{
    use InteractsWithListPeriod;

    /**
     * Archived cashboxes stay in the list (old records use them) but are marked.
     *
     * @return array{
     *     cashboxes: list<array{id: int, name: string, category_id: ?int}>,
     *     cashbox_categories: list<array{id: int, name: string}>,
     *     currencies: list<array{id: int, name: string}>,
     *     base_currency_id: int,
     *     usd_currency_id: int,
     * }
     */
    private function cashFilterOptions(): array
    {
        return [
            'cashboxes' => Cashbox::query()
                ->orderByRaw('status = ? desc', [Cashbox::STATUS_ACTIVE])
                ->orderBy('sort_order')
                ->orderBy('id')
                ->get(['id', 'name', 'status', 'category_id'])
                ->map(fn (Cashbox $cashbox): array => [
                    'id' => $cashbox->id,
                    'name' => $cashbox->status === Cashbox::STATUS_ACTIVE ? $cashbox->name : $cashbox->name.' (архив)',
                    'category_id' => $cashbox->category_id,
                ])
                ->all(),
            'cashbox_categories' => CashboxCategory::query()->orderBy('name')->get(['id', 'name'])->toArray(),
            'currencies' => Currency::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'base_currency_id' => Currency::UZS_ID,
            'usd_currency_id' => Currency::USD_ID,
        ];
    }
}
