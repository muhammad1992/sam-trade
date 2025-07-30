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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Склад';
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

                TextColumn::make('warehouse.name')
                    ->sortable()
                    ->label('Склад'),

//                TextColumn::make('type_id')
//                    ->default(fn ($record) => $record->item?->types->first()?->name ?? '-')
//                    ->sortable()
//                    ->label('Тип'),

                TextColumn::make('item.name')
                    ->sortable()
                    ->label('Запчасть'),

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

                //type_id
                Filter::make('type_id')
                    ->schema([
                        Select::make('type_id')
                            ->options(DeviceType::all()->pluck('name', 'id'))
                            ->label('Тип')
                            ->reactive()
                            ->placeholder('Выберите тип')
                    ])
                    ->query(function ($query, $data) {
                        if (!$data['type_id']) return $query;

                        return $query->whereHas('item', function ($query) use ($data) {
                            return $query->whereHas('types', function ($query) use ($data) {
                                return $query->where('device_types.id', $data['type_id']);
                            });
                        });
                    }),

                //item_id
                Filter::make('item_id')
                    ->schema([
                        Select::make('item_id')
                            ->relationship('item', 'name')
//                            ->options(function (Forms\Get $get) {
//                                $typeId = $get('type_id');
//                                if ($typeId) {
//                                    return Item::whereHas('types', function ($q) use ($typeId) {
//                                        $q->where('device_types.id', $typeId);
//                                    })
//                                        ->select(['goods.id', 'goods.name'])
//                                        ->pluck('name', 'id');
//                                }
//                                return [];
//                            })
                            ->label('Запчасть')
                            ->placeholder('Выберите запчасть')
                    ])
                    ->query(function ($query, $data) {
                        if (!$data['item_id']) return $query;

                        return $query->where('item_id', $data['item_id']);
                    }),
            ], FiltersLayout::AboveContent)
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
            ->where('rn', 1)
            ;
//            ->ddRawSql();
    }
}
