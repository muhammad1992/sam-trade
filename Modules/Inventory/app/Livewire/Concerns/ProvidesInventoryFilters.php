<?php

namespace Modules\Inventory\Livewire\Concerns;

use Illuminate\Support\Facades\Validator;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;

trait ProvidesInventoryFilters
{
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

    /**
     * @return array{0: string, 1: string}
     */
    private function validatedPeriod(string $dateFrom, string $dateTo): array
    {
        $period = Validator::make(['date_from' => $dateFrom, 'date_to' => $dateTo], [
            'date_from' => ['required', 'date_format:Y-m-d'],
            'date_to' => ['required', 'date_format:Y-m-d', 'after_or_equal:date_from'],
        ])->validate();

        return [$period['date_from'], $period['date_to']];
    }

    private static function documentNumber(string $prefix, int $id): string
    {
        return $prefix.'-'.str_pad((string) $id, 5, '0', STR_PAD_LEFT);
    }
}
