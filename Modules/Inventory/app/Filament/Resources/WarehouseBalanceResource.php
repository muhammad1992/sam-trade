<?php

namespace Modules\Inventory\Filament\Resources;

use App\Filament\GoodCategoryFields;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages\ListWarehouseBalances;
use Modules\Inventory\Models\Item;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Models\Good;

class WarehouseBalanceResource extends Resource
{
    protected static ?string $model = WarehouseBalance::class;

    protected static ?string $navigationLabel = 'Остаток';

    protected static ?string $breadcrumb = 'Остаток';

    protected static ?string $label = 'Остаток';

    protected static ?string $pluralLabel = 'Остаток';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static ?int $navigationSort = 3;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                //                Tables\Columns\TextColumn::make('date')
                //                    ->date()
                //                    ->sortable()
                //                    ->label('Дата'),

                //                TextColumn::make('type_id')
                //                    ->default(fn ($record) => $record->item?->types->first()?->name ?? '-')
                //                    ->sortable()
                //                    ->label('Тип'),

                TextColumn::make('item.category.name')
                    ->label('Категория')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.name')
                    ->sortable()
                    ->label('Товар'),

                TextColumn::make('amount')
                    ->sortable()
                    ->label('Количество'),

                TextColumn::make('package_breakdown')
                    ->label('В коробках')
                    ->state(fn ($record): string => $record->item_units_per_package
                        ? Good::formatPackageBreakdown($record->amount, (int) $record->item_units_per_package)
                        : '—'),

                TextColumn::make('warehouse.name')
                    ->sortable()
                    ->label('Склад'),
            ])
            ->filters([
                GoodCategoryFields::filter(productFilterPath: 'item_id.item_id'),
                // date
                //                Tables\Filters\Filter::make('date')
                //                    ->form([
                //                        DatePicker::make('date')
                //                            ->default(date('Y-m-d'))
                //                            ->label('Дата')
                //                            ->placeholder('Выберите дату')
                //                    ])
                //                    ->query(function ($query, $data) {
                //                        if (!$data['date']) return $query;
                //
                //                        return $query->where('date', $data['date']);
                //                    }),

                // item_id
                Filter::make('item_id')
                    ->schema([
                        Select::make('item_id')
                            ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get, '../category_id.value'))
                            ->label('Товар')
                            ->placeholder('Выберите товар')
                            ->searchable()
                            ->preload(),
                    ])
                    ->query(function ($query, $data) {
                        if (! $data['item_id']) {
                            return $query;
                        }

                        return $query->where('item_id', $data['item_id']);
                    }),

                // warehouse_id
                Filter::make('warehouse_id')
                    ->schema([
                        Select::make('warehouse_id')
                            ->relationship('warehouse', 'name', modifyQueryUsing: function ($query) {
                                return $query->orderBy('id');
                            })
                            ->label('Склад')
                            ->placeholder('Выберите склад'),
                    ])
                    ->query(function ($query, $data) {
                        if (! $data['warehouse_id']) {
                            return $query;
                        }

                        return $query->where('warehouse_id', $data['warehouse_id']);
                    }),
            ], FiltersLayout::AboveContent)->deferFilters(false)
            ->defaultSort(fn ($query) => $query->orderBy('item_sort_order', 'asc')->orderBy('item_name', 'asc')->orderBy('warehouse_name', 'asc'))
            ->defaultKeySort(false)
            ->paginated(false);
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListWarehouseBalances::route('/'),
        ];
    }

    public static function getEloquentQuery(): Builder
    {
        //        return parent::getEloquentQuery()
        //            ->fromSub(function ($query) {
        //                return $query->from('warehouse_balances')
        //                    ->select([
        //                        'warehouse_id',
        //                        'item_id',
        //                        'amount',
        //                    ])
        //                    ->addSelect('
        //                        ROW_NUMBER() OVER (
        //                             PARTITION BY warehouse_id, item_id
        //                             ORDER BY date DESC
        //                        ) AS rn
        //                    ');
        //            }, 'warehouse_balances')
        //            ->where('rn', 1)
        // //            ;
        //            ->ddRawSql();

        return parent::getEloquentQuery()
            ->fromRaw('
                    (
                        select id, warehouse_id,
                         item_id,
                         amount,
                         ROW_NUMBER() OVER (
                             PARTITION BY warehouse_id, item_id
                             ORDER BY date DESC
                             ) AS rn
                        from warehouse_balances
                    ) warehouse_balances
            ')
            ->addSelect([
                'warehouse_balances.*',
                'items.sort_order as item_sort_order',
                'items.name as item_name',
                'items.units_per_package as item_units_per_package',
                'warehouses.name as warehouse_name',
            ])
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_balances.warehouse_id')
            ->join('goods as items', 'items.id', '=', 'warehouse_balances.item_id')
            ->where('rn', 1);
        //            ->ddRawSql();
    }
}
