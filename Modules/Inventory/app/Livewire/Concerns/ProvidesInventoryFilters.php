<?php

namespace Modules\Inventory\Livewire\Concerns;

use App\Livewire\Concerns\InteractsWithListPeriod;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;

trait ProvidesInventoryFilters
{
    use InteractsWithListPeriod;

    /**
     * @return array{
     *     categories: list<array{id: int, name: string}>,
     *     warehouses: list<array{id: int, name: string}>,
     *     goods: list<array{id: int, name: string, category_id: ?int}>,
     * }
     */
    private function filterOptions(): array
    {
        return [
            'categories' => GoodCategory::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name'])->toArray(),
            'warehouses' => Warehouse::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'goods' => Good::query()->orderBy('sort_order')->orderBy('name')->get(['id', 'name', 'category_id'])->toArray(),
        ];
    }

    /**
     * @return array{currencies: list<array{id: int, name: string}>, base_currency_id: int}
     */
    private function currencyOptions(): array
    {
        return [
            'currencies' => Currency::query()->orderBy('id')->get(['id', 'name'])->toArray(),
            'base_currency_id' => Currency::UZS_ID,
        ];
    }
}
