<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Schemas\Components\Grid;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages\ListWarehouseTransfers;
use Filament\Forms;
use Filament\Forms\Components\Select;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\RelationManagers;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseTransfer;
use Modules\Inventory\Models\Item;
use Modules\Repair\Models\DeviceType;

class WarehouseTransferResource extends Resource
{
    protected static ?string $model = WarehouseTransfer::class;

    protected static ?string $navigationLabel = "Перевозки между складами";
    protected static ?string $breadcrumb = 'Перевозки между складами';
    protected static ?string $label = 'Перевозки между складами';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make(1)
                    ->schema([

                        Grid::make()
                            ->schema([
                                Radio::make('warehouse_transfer')
                                    ->label('Складской трансфер')
                                    ->options(function () {
                                        $warehouses = Warehouse::all();
                                        $options = [];

                                        foreach ($warehouses as $from) {
                                            foreach ($warehouses as $to) {
                                                if ($from->id !== $to->id) { // O'zidan o'ziga yo'nalishni chiqarib tashlash
                                                    $options["{$from->id}-{$to->id}"] = "{$from->name} -> {$to->name}";
                                                }
                                            }
                                        }
                                        return $options;
                                    })
                                    ->reactive()
//                            ->default(function () {
//                                $firstWarehouse = Warehouse::first();
//                                $secondWarehouse = Warehouse::skip(1)->first();
//                                return $firstWarehouse && $secondWarehouse ? "{$firstWarehouse->id}-{$secondWarehouse->id}" : null;
//                            })
                                    ->afterStateUpdated(function ($state, callable $set) {
                                        $set('selected_warehouse_transfer', $state); // Tanlangan qiymatni saqlash uchun
                                    })
                                    ->required()
                                    ->columnSpan(2),

                                DatePicker::make('date')
                                    ->label('Дата')
                                    ->required()
                                    ->default(now())
                                    ->columnSpan(2),
                                Textarea::make('note')
                                    ->label('Примечание')
                                    ->columnSpan(3),

                            ])->columns(7),

                        Repeater::make('items')
                            ->label('Добавить элементы')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        Select::make('type_id')
                                            ->label('Тип устройства')
                                            ->searchable()
                                            ->reactive()
                                            ->options(DeviceType::all()->pluck('name', 'id'))
                                            ->afterStateUpdated(fn(callable $set) => $set('item_id', null))
                                            ->default(fn($record) => $record?->item?->type_id)
                                            ->required(),

                                        Select::make('item_id')
                                            ->label('Запчасть')
                                            ->reactive()
                                            ->searchable()
                                            ->options(function (callable $get) {
                                                $typeId = $get('type_id'); // Type ID ni oladi
                                                if (!$typeId) {
                                                    return []; // Agar type tanlanmagan bo‘lsa, bo‘sh array
                                                }
                                                return DeviceType::find($typeId)->parts()
                                                    ->select('goods.id', 'goods.name')
                                                    ->pluck('name', 'id');
                                            })
                                            ->default(fn($record) => $record?->item_id),

                                        TextInput::make('amount')
                                            ->label('Количество')
                                            ->required()
                                            ->reactive()
//                                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
//                                                $itemId = $get('item_id');
//                                                $warehouseTransfer = $get('selected_warehouse_transfer');
//
//                                                if ($warehouseTransfer && $itemId) {
//                                                    [$fromWarehouseId, $toWarehouseId] = explode('-', $warehouseTransfer);
//                                                    $ostatka = $this->calculateOstatka($itemId, $fromWarehouseId);
//
//                                                    if ($state > $ostatka) {
//                                                        $set('amount', $ostatka); // Maksimal qiymatni o'rnatish
//                                                        Notification::make()
//                                                            ->title('Xatolik!')
//                                                            ->body("Qoldiq: $ostatka. Bu qiymatdan ortiqcha kiritib bo'lmaydi.")
//                                                            ->warning()
//                                                            ->send();
//                                                    }
//                                                }
//                                            })
                                            ->numeric(),
                                    ])
                            ])
                            ->visible(function ($operation) {
                                if ($operation == 'create') {
                                    return true;
                                } else {
                                    return false;
                                }
                            })
                            ->columnSpanFull() // Ekranni to'liq qoplaydi
                            ->addActionLabel('Добавить новый элемент') // Tugma nomi
                            ->required(),

                        Grid::make(3)
                            ->schema([
                                Select::make('type_id')
                                    ->label('Тип устройства')
                                    ->searchable()
                                    ->reactive()
                                    ->options(DeviceType::all()->pluck('name', 'id'))
                                    ->afterStateUpdated(fn(callable $set) => $set('item_id', null))
                                    ->default(fn($record) => $record?->item?->type_id)
                                    ->required(),

                                Select::make('item_id')
                                    ->label('Запчасть')
                                    ->reactive()
                                    ->searchable()
                                    ->options(function (callable $get) {
                                        $typeId = $get('type_id'); // Type ID ni oladi
                                        if (!$typeId) {
                                            return []; // Agar type tanlanmagan bo‘lsa, bo‘sh array
                                        }
                                        return DeviceType::find($typeId)->parts()
                                            ->select('goods.id', 'goods.name')
                                            ->pluck('name', 'id');
                                    })
                                    ->default(fn($record) => $record?->item_id),

                                TextInput::make('amount')
                                    ->label('Сумма')
                                    ->required()
//                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
//                                        $itemId = $get('item_id');
//                                        $warehouseTransfer = $get('warehouse_transfer');
//
//                                        if ($warehouseTransfer && $itemId) {
//                                            [$fromWarehouseId, $toWarehouseId] = explode('-', $warehouseTransfer);
//                                            $ostatka = $this->calculateOstatka($itemId, $fromWarehouseId);
//
//                                            if ($state > $ostatka) {
//                                                $set('amount', $ostatka); // Maksimal qiymatni o'rnatish
//                                                Notification::make()
//                                                    ->title('Ошибка!')
//                                                    ->body("Остальные: $ostatka. Вы не можете ввести больше этого значения.")
//                                                    ->warning()
//                                                    ->send();
//                                            }
//                                        }
//                                    })
                                    ->numeric(),
                            ])->visible(function ($operation) {
                                if ($operation == 'edit') {
                                    return true;
                                } else {
                                    return false;
                                }
                            })
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
//            ->defaultGroup('date')
            ->groupingDirectionSettingHidden()
            ->groups([
                Group::make('date')
                    ->label('Дата')
                    ->date('d.m.Y')
                    ->orderQueryUsing(function ($query, $direction) {
                        $query->orderBy('date', 'desc');
                    }),
            ])
            ->columns([
                TextColumn::make('date')
                    ->date()
                    ->sortable(),
                TextColumn::make('warehouse_transfer')
                    ->label('Складской трансфер')
                    ->getStateUsing(function ($record) {
                        return '<span style="color: red;">' . $record->fromWarehouse->name . '</span>' . ' -> ' . '<span style="color: green;">' . $record->toWarehouse->name . '</span>';
                    })
                    ->html()
                    ->numeric()
                    ->sortable(),
                TextColumn::make('item.types.name')
                    ->label('Тип устройства')
                    ->numeric()
                    ->wrap()
                    ->badge()
                    ->sortable(),
                TextColumn::make('item.name')
                    ->label('Запчасть')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->label('Сумма')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('warehouse_transfer')
                    ->label('Складской трансфер')
                    ->options(function () {
                        $warehouses = Warehouse::all();
                        $options = [];

                        foreach ($warehouses as $from) {
                            foreach ($warehouses as $to) {
                                if ($from->id !== $to->id) { // O'zidan o'ziga yo'nalishni chiqarib tashlash
                                    $options["{$from->id}-{$to->id}"] = "{$from->name} -> {$to->name}";
                                }
                            }
                        }
                        return $options;
                    })->query(function ($query, $data) {
                        if ($data['value']) {
                            [$from, $to] = explode('-', $data['value']);
                            $query->where(function ($subQuery) use ($data, $to, $from) {
                                $subQuery->where('from_warehouse_id', $from)
                                    ->where('to_warehouse_id', $to);
                            });
                        }
                    })
                    ->preload(),
                Filter::make('type_item')
                    ->schema([
                        Select::make('type_id')
                            ->label('Тип устройства')
                            ->searchable()
                            ->options(DeviceType::all()->pluck('name', 'id'))
                            ->reactive()
                            ->afterStateUpdated(fn($state, callable $set) => $set('item_id', null)),

                        Select::make('item_id')
                            ->label('Запчасть')
                            ->searchable()
                            ->optionsLimit(200)
                            ->options(function (Get $get) {
                                $typeId = $get('type_id');
                                if ($typeId) {
                                    return DeviceType::find($typeId)->parts()
                                        ->select('goods.id', 'goods.name')
                                        ->pluck('name', 'id');
                                }
                                return [];
                            })
                    ])->columns(2)
                    ->query(function ($query, $data) {
                        if ($data['type_id']) {
                            $query->whereHas('item', function ($q) use ($data) {
                                $q->whereHas('types', function ($q) use ($data) {
                                    $q->where('device_types.id', $data['type_id']);
                                });
                            });
                        }
                        if ($data['type_id'] && $data['item_id']) {
                            $query->where('item_id', $data['item_id']);
                        }
                    }),
//                Filter::make('date')
//                    ->form([
//                        DatePicker::make('date')->default(Carbon::today())->locale('uz'),
//                    ])->query(function ($query, array $data) {
//                        return $query->where('date', $data);
//                    })->columns(2),
            ], FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->recordActions([
                EditAction::make()
                    ->mutateRecordDataUsing(function (array $data): array {
//                        dd($data);
                        $data['warehouse_transfer'] = $data['from_warehouse_id'] . '-' . $data['to_warehouse_id'];
                        $data['type_id'] = Item::find($data['item_id'])->types()->first()->id;
                        return $data;
                    }),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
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
            'index' => ListWarehouseTransfers::route('/'),
//            'create' => Pages\CreateWarehouseTransfer::route('/create'),
//            'edit' => Pages\EditWarehouseTransfer::route('/{record}/edit'),
        ];
    }

}
