<?php

namespace Modules\Inventory\Filament\Resources;

use App\Models\Furniture;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages;
use Modules\Inventory\Filament\Resources\ReceiptResource\RelationManagers;
use Modules\Inventory\Models\Receipt;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;

class ReceiptResource extends Resource
{
    protected static ?string $model = Receipt::class;

    protected static ?string $navigationLabel = "Приход";

    protected static ?string $modelLabel = 'Приход';

    protected static ?string $breadcrumb = 'Приход';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 1;

    public static function form(Form $form): Form
    {
        return $form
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

                        Forms\Components\Select::make('item_id')
                            ->label('Запчасть')
                            ->reactive()
                            ->searchable()
                            ->options(function (callable $get) {
                                $typeId = $get('type_id'); // Type ID ni oladi
                                if (!$typeId) {
                                    return []; // Agar type tanlanmagan bo‘lsa, bo‘sh array
                                }
                                return DeviceType::find($typeId)->parts()
                                    ->select('device_parts.id', 'device_parts.name')
                                    ->pluck('name', 'id');
                            })
                            ->default(fn($record) => $record?->item_id),

                        Forms\Components\TextInput::make('amount')
                            ->label('Количество')
                            ->required(),

//                        Forms\Components\TextInput::make('cost')
//                            ->label('Цена')
//                            ->numeric()
//                            ->required(),

                        DatePicker::make('date')
                            ->label('Дата создания')
                            ->default(now()),

                        Forms\Components\Select::make('warehouse_id')
                            ->label('Склад')
                            ->relationship('warehouse', 'name')
                            ->required(),

                        Grid::make(1)
                            ->columnSpan(3)
                            ->schema([
                                Forms\Components\Textarea::make('note')
                                    ->label('Примечание')
                            ])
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
                TextColumn::make('date')->label('Дата')
                    ->date('d.m.Y'),

                TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.types.name')
                    ->label('Тип устройства')
                    ->wrap()
                    ->badge()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('item.name')
                    ->label('Запчасть')
                    ->wrap()
                    ->searchable()
                    ->sortable(),

                TextColumn::make('amount')
                    ->label('Количество')
                    ->wrap()
                    ->summarize(Sum::make()->label('Сумма')->numeric())
                    ->sortable(),

//                TextColumn::make('cost')
//                    ->label('Цена')
//                    ->wrap()
//                    ->numeric()
//                    ->sortable(),

//                TextColumn::make('summa')
//                    ->label('Сумма')
//                    ->getStateUsing(function (Receipt $record) {
//                        return $record->amount * $record->cost;
//                    })
//                    ->numeric()
////                    ->summarize(Sum::make('summa')->label('Сумма')->numeric())
//                    ->wrap()
//                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание')
                    ->wrap()
                    ->sortable(),

            ])
            ->filters([
                Filter::make('type_item')
                    ->form([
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
                            ->options(function (Forms\Get $get) {
                                $typeId = $get('type_id');
                                if ($typeId) {
                                    return DevicePart::whereHas('types', function ($q) use ($typeId) {
                                        $q->where('device_types.id', $typeId);
                                    })
                                        ->select(['device_parts.id', 'device_parts.name'])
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
            ->filtersFormColumns(2)
            ->actions([
                Tables\Actions\EditAction::make()
                    ->mutateRecordDataUsing(function (array $data): array {
                        $data['type_id'] = DevicePart::whereId($data['item_id'])->first()->type_id;
                        return $data;
                    }),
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
            'index' => Pages\ListReceipts::route('/'),
//            'create' => Pages\CreateReceipt::route('/create'),
//            'edit' => Pages\EditReceipt::route('/{record}/edit'),
        ];
    }
}
