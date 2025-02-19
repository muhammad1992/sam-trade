<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Forms\Components\DatePicker;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\RelationManagers;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;

class WarehouseBalanceResource extends Resource
{
    protected static ?string $model = WarehouseBalance::class;

    protected static ?string $navigationLabel = "Остаток";
    protected static ?string $breadcrumb = 'Остаток';
    protected static ?string $label = 'Остаток';
    protected static ?string $pluralLabel = 'Остаток';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 3;


    public static function form(Form $form): Form
    {
        return $form
            ->schema([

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

                Tables\Columns\TextColumn::make('warehouse.name')
                    ->sortable()
                    ->label('Склад'),

                Tables\Columns\TextColumn::make('type_id')
                    ->default(fn ($record) => $record->item?->types->first()?->name ?? '-')
                    ->sortable()
                    ->label('Тип'),

                Tables\Columns\TextColumn::make('item.name')
                    ->sortable()
                    ->label('Запчасть'),

                Tables\Columns\TextColumn::make('amount')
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
                Tables\Filters\Filter::make('warehouse_id')
                    ->form([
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
                Tables\Filters\Filter::make('type_id')
                    ->form([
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
                Tables\Filters\Filter::make('item_id')
                    ->form([
                        Select::make('item_id')
                            ->relationship('item', 'name')
//                            ->options(function (Forms\Get $get) {
//                                $typeId = $get('type_id');
//                                if ($typeId) {
//                                    return DevicePart::whereHas('types', function ($q) use ($typeId) {
//                                        $q->where('device_types.id', $typeId);
//                                    })
//                                        ->select(['device_parts.id', 'device_parts.name'])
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
            ], Tables\Enums\FiltersLayout::AboveContent)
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
            'index' => Pages\ListWarehouseBalances::route('/'),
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
