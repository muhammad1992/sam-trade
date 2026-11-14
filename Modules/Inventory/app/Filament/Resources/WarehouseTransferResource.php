<?php

namespace Modules\Inventory\Filament\Resources;

use App\Filament\GoodCategoryFields;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Radio;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages\ListWarehouseTransfers;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseTransfer;

class WarehouseTransferResource extends Resource
{
    protected static ?string $model = WarehouseTransfer::class;

    protected static ?string $navigationLabel = 'Перевозки между складами';

    protected static ?string $breadcrumb = 'Перевозки между складами';

    protected static ?string $label = 'Перевозки между складами';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string|\UnitEnum|null $navigationGroup = 'Склад';

    protected static ?int $navigationSort = 4;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Grid::make()
                    ->columnSpanFull()
                    ->schema([

                        Grid::make()
                            ->columnSpanFull()
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        Radio::make('from_warehouse_id')
                                            ->label('Из склада')
                                            ->options(fn () => Warehouse::query()->pluck('name', 'id'))
                                            ->reactive()
                                            ->required()
                                            ->rules(['different:to_warehouse_id'])
                                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                                if ($state && $state === $get('to_warehouse_id')) {
                                                    $set('from_warehouse_id', null);
                                                }
                                            }),
                                        Radio::make('to_warehouse_id')
                                            ->label('На склад')
                                            ->options(fn () => Warehouse::query()->pluck('name', 'id'))
                                            ->reactive()
                                            ->required()
                                            ->rules(['different:from_warehouse_id'])
                                            ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                                // Prevent selecting the same warehouse for from and to
                                                if ($state && $state === $get('from_warehouse_id')) {
                                                    $set('to_warehouse_id', null);
                                                }
                                            }),
                                    ])
                                    ->columnSpan(2),

                                DatePicker::make('date')
                                    ->label('Дата')
                                    ->required()
                                    ->default(now()),
                                Textarea::make('note')
                                    ->columnSpan(3)
                                    ->label('Примечание'),

                            ])->columns(3),

                        Repeater::make('items')
                            ->label('Добавить элементы')
                            ->schema([
                                Grid::make(4)
                                    ->schema([

                                        GoodCategoryFields::select(),

                                        Select::make('item_id')
                                            ->label('Товар')
                                            ->reactive()
                                            ->searchable()
                                            ->preload()
                                            ->columnSpan(2)
                                            ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get))
                                            ->default(fn ($record) => $record?->item_id),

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
                                    ]),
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

                        Grid::make(4)
                            ->columnSpanFull()
                            ->schema([
                                GoodCategoryFields::select(),

                                Select::make('item_id')
                                    ->label('Товар')
                                    ->reactive()
                                    ->searchable()
                                    ->preload()
                                    ->columnSpan(2)
                                    ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get))
                                    ->default(fn ($record) => $record?->item_id),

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
                            }),
                    ]),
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
                    ->label('Дата')
                    ->date()
                    ->sortable(),
                TextColumn::make('warehouse_transfer')
                    ->label('Складской трансфер')
                    ->getStateUsing(function ($record) {
                        return '<span style="color: red;">'.$record->fromWarehouse->name.'</span>'.' -> '.'<span style="color: green;">'.$record->toWarehouse->name.'</span>';
                    })
                    ->html()
                    ->numeric()
                    ->sortable(),
                TextColumn::make('item.category.name')
                    ->label('Категория')
                    ->placeholder('—')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.name')
                    ->label('Товар')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount')
                    ->numeric()
                    ->label('Сумма')
                    ->sortable(),
            ])
            ->filters([
                GoodCategoryFields::filter(productFilterPath: 'type_item.item_id'),
                Filter::make('warehouse_transfer')
                    ->label('Складской трансфер')
                    ->schema([
                        Select::make('from_warehouse_id')
                            ->label('Из склада')
                            ->options(Warehouse::all()->pluck('name', 'id'))
                            ->searchable(),
                        Select::make('to_warehouse_id')
                            ->label('На склад')
                            ->options(Warehouse::all()->pluck('name', 'id'))
                            ->searchable(),
                    ])->columns(2)
                    ->query(function ($query, $data) {
                        if (! empty($data['from_warehouse_id'])) {
                            $query->where('from_warehouse_id', $data['from_warehouse_id']);
                        }
                        if (! empty($data['to_warehouse_id'])) {
                            $query->where('to_warehouse_id', $data['to_warehouse_id']);
                        }
                    }),
                Filter::make('type_item')
                    ->schema([
                        Select::make('item_id')
                            ->label('Товар')
                            ->searchable()
                            ->preload()
                            ->relationship('item', 'name', modifyQueryUsing: fn (Builder $query, Get $get): Builder => GoodCategoryFields::constrainGoods($query, $get, '../category_id.value')),
                    ])->columns(1)
                    ->query(function ($query, $data) {
                        if ($data['item_id']) {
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
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ])
            ->defaultSort(fn ($query) => $query->orderBy('date', 'desc')->orderBy('created_at', 'desc'))
            ->defaultKeySort(false);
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
