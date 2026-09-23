<?php

namespace App\Filament;

use Filament\Forms\Components\Select;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Tables\Filters\SelectFilter;
use Illuminate\Database\Eloquent\Builder;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;

class GoodCategoryFields
{
    public static function select(): Select
    {
        return Select::make('category_id')
            ->label('Категория')
            ->placeholder('Все категории')
            ->options(fn (): array => self::options())
            ->searchable()
            ->live()
            ->dehydrated(false)
            ->afterStateHydrated(function (Select $component, Get $get): void {
                $component->state(Good::find($get('item_id'))?->category_id);
            })
            ->afterStateUpdated(function ($state, Get $get, Set $set): void {
                if (filled($state) && filled($get('item_id'))
                    && ! Good::query()->whereKey($get('item_id'))->where('category_id', $state)->exists()) {
                    $set('item_id', null, shouldCallUpdatedHooks: true);
                }
            });
    }

    public static function filter(string $relationship = 'item'): SelectFilter
    {
        return SelectFilter::make('category_id')
            ->label('Категория')
            ->options(fn (): array => self::options())
            ->searchable()
            ->query(fn (Builder $query, array $data): Builder => $query
                ->when(filled($data['value'] ?? null), fn (Builder $query): Builder => $query
                    ->whereHas($relationship, fn (Builder $query): Builder => $query
                        ->where('category_id', $data['value']))));
    }

    public static function constrainGoods(Builder $query, Get $get): Builder
    {
        return $query
            ->when(filled($get('category_id')), fn (Builder $query): Builder => $query
                ->where('category_id', $get('category_id')))
            ->orderBy('sort_order')
            ->orderBy('name');
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return GoodCategory::query()->orderBy('sort_order')->orderBy('name')->pluck('name', 'id')->all();
    }
}
