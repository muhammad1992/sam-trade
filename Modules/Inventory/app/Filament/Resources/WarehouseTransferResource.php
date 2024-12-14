<?php

namespace Modules\Inventory\Filament\Resources;

use Carbon\Carbon;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\RelationManagers;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseTransfer;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;

class WarehouseTransferResource extends Resource
{
    protected static ?string $model = WarehouseTransfer::class;

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(1)
                    ->schema([
                        Forms\Components\Radio::make('warehouse_transfer')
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
                            ->required(),
                        Grid::make(3)
                            ->schema([
                                Forms\Components\Textarea::make('note')
                                    ->columnSpanFull(),
                            ]),
                        Forms\Components\Repeater::make('items')
                            ->label('Add Items')
                            ->schema([
                                Grid::make(3)
                                    ->schema([
                                        Forms\Components\Select::make('item_id')
                                            ->relationship('item', 'name')
                                            ->required(),
                                        Forms\Components\DatePicker::make('date')
                                            ->required()
                                            ->default(now()),
                                        Forms\Components\TextInput::make('amount')
                                            ->required()
                                            ->numeric(),
                                        // Radio va note qiymatlari ham har bir obyektga tushadi
                                        Forms\Components\Hidden::make('warehouse_transfer')
                                            ->default(fn ($get) => $get('warehouse_transfer')),
                                        Forms\Components\Hidden::make('note')
                                            ->default(fn ($get) => $get('note')),
                                    ])
                            ])
                            ->columnSpanFull() // Ekranni to'liq qoplaydi
                            ->createItemButtonLabel('Add New Item') // Tugma nomi
                            ->required(),
//                        Grid::make(3)
//                            ->schema([
//                                Forms\Components\Select::make('item_id')
//                                    ->relationship('item', 'name')
//                                    ->required(),
//                                Forms\Components\DatePicker::make('date')
//                                    ->required()
//                                    ->default(now()),
//                                Forms\Components\TextInput::make('amount')
//                                    ->required()
//                                    ->numeric()
//                                ]),

                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->date()
                    ->sortable(),
                Tables\Columns\TextColumn::make('fromWarehouse.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('toWarehouse.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('item.name')
                    ->numeric()
                    ->sortable(),
                Tables\Columns\TextColumn::make('amount')
                    ->numeric()
                    ->sortable(),
            ])
            ->filters([
                Filter::make('type_item')
                    ->form([
                        Select::make('type_id')
                            ->label('type')
                            ->searchable()
                            ->options(DeviceType::all()->pluck('name', 'id'))
                            ->reactive()
                            ->afterStateUpdated(fn($state, callable $set) => $set('item_id', null)),

                        Select::make('item_id')
                            ->label('zapchast')
                            ->searchable()
                            ->optionsLimit(200)
                            ->options(function (Forms\Get $get) {
                                $typeId = $get('type_id');
                                if ($typeId) {
                                    return DevicePart::where('type_id', $typeId)->pluck('name', 'id');
                                }
                                return [];
                            })
                    ])->columns(2)
                    ->query(function ($query, $data) {
                        if ($data['type_id']) {
                            $query->whereHas('item', function ($q) use ($data) {
                                $q->where('type_id', $data['type_id']);
                            });
                        }
                        if ($data['type_id'] && $data['item_id']) {
                            $query->where('item_id', $data['item_id']);
                        }
                    }),
                Filter::make('date')
                    ->form([
                        DatePicker::make('date')->default(Carbon::today())->locale('uz'),
                    ])->query(function ($query, array $data) {
                        return $query->where('date', $data);
                    })->columns(2),
            ],FiltersLayout::AboveContent)
            ->filtersFormColumns(3)
            ->actions([
                Tables\Actions\EditAction::make(),
                Tables\Actions\DeleteAction::make(),
            ])
            ->bulkActions([
                Tables\Actions\BulkActionGroup::make([
                    Tables\Actions\DeleteBulkAction::make(),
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
            'index' => Pages\ListWarehouseTransfers::route('/'),
//            'create' => Pages\CreateWarehouseTransfer::route('/create'),
//            'edit' => Pages\EditWarehouseTransfer::route('/{record}/edit'),
        ];
    }
}
