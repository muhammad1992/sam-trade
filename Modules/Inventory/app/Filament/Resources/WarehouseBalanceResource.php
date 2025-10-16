<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Enums\FiltersLayout;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages\ListWarehouseBalances;
use Filament\Forms\Components\DatePicker;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\RelationManagers;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Inventory\Models\Item;
use Modules\Repair\Models\DeviceType;

class WarehouseBalanceResource extends Resource
{
    protected static ?string $model = WarehouseBalance::class;

    protected static ?string $navigationLabel = "Остаток";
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
//            ->defaultGroup('item.sort_order')
            ->columns([
//                Tables\Columns\TextColumn::make('date')
//                    ->date()
//                    ->sortable()
//                    ->label('Дата'),

//                TextColumn::make('type_id')
//                    ->default(fn ($record) => $record->item?->types->first()?->name ?? '-')
//                    ->sortable()
//                    ->label('Тип'),

                TextColumn::make('item.name')
                    ->sortable()
                    ->label('Запчасть'),

                TextColumn::make('warehouse.name')
                    ->sortable()
                    ->label('Склад'),

                TextColumn::make('amount')
                    ->sortable()
                    ->label('Количество'),
            ])
            ->filters([
                //date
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

                //warehouse_id
                Filter::make('warehouse_id')
                    ->schema([
                        Select::make('warehouse_id')
                            ->relationship('warehouse', 'name', modifyQueryUsing: function ($query) {
                                return $query->orderBy('id');
                            })
                            ->label('Склад')
                            ->placeholder('Выберите склад')
                    ])
                    ->query(function ($query, $data) {
                        if (!$data['warehouse_id']) return $query;

                        return $query->where('warehouse_id', $data['warehouse_id']);
                    }),

                //item_id
                Filter::make('item_id')
                    ->schema([
                        Select::make('item_id')
                            ->relationship('item', 'name')
                            ->label('Товар')
                            ->placeholder('Выберите товар')
                    ])
                    ->query(function ($query, $data) {
                        if (!$data['item_id']) return $query;

                        return $query->where('item_id', $data['item_id']);
                    }),
            ], FiltersLayout::AboveContent)
            ->defaultSort(fn($query) => $query->orderBy('item_sort_order', 'asc')->orderBy('item_name', 'asc')->orderBy('warehouse_name', 'asc'))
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
////            ;
//            ->ddRawSql();

        return parent::getEloquentQuery()
            ->fromRaw("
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
            ")
            ->addSelect([
                'warehouse_balances.*',
                'items.sort_order as item_sort_order',
                'items.name as item_name',
                'warehouses.name as warehouse_name'
            ])
            ->join('warehouses', 'warehouses.id', '=', 'warehouse_balances.warehouse_id')
            ->join('goods as items', 'items.id', '=', 'warehouse_balances.item_id')
            ->where('rn', 1);
//            ->ddRawSql();
    }
}
