<?php

namespace Modules\Inventory\Filament\Resources;

use App\Models\Furniture;
use Carbon\Carbon;
use Filament\Forms\Components\Component;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Grid;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages;
use Modules\Inventory\Filament\Resources\ReceiptResource\RelationManagers;
use Modules\Inventory\Models\Receipt;
use Filament\Forms;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use Modules\Repair\Models\DevicePart;
use Modules\Repair\Models\DeviceType;

class ReceiptResource extends Resource
{
    protected static ?string $model = Receipt::class;

    protected static ?string $navigationLabel = "Приходи";

    protected static ?string $modelLabel = 'Приход';

    protected static ?string $breadcrumb = 'Приходи';

    protected static ?string $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static ?string $navigationGroup = 'Склад';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Grid::make(3)
                    ->schema([
                        Forms\Components\Select::make('warehouse_id')
                            ->label('Склад')
                            ->relationship('warehouse', 'name')
                            ->required(),

                        Select::make('type_id')
                            ->label('Тип устройства')
                            ->searchable()
                            ->reactive()
                            ->options(DeviceType::all()->pluck('name', 'id'))
                            ->afterStateUpdated(fn(callable $set) => $set('item_id', null))
                            ->default(fn ($record) => $record?->item?->type_id)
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
                                return DevicePart::where('type_id', $typeId)->pluck('name', 'id');
                            })
                            ->default(fn ($record) => $record?->item_id),

                        Forms\Components\TextInput::make('amount')
                            ->label('Количество')
                            ->required(),

                        Forms\Components\TextInput::make('cost')
                            ->label('Цена')
                            ->numeric()
                            ->required(),

                        DatePicker::make('date')
                            ->label('Дата создания')
                            ->default(now()),

                        Grid::make(1)
                            ->columnSpan(3)
                            ->schema([
                                Forms\Components\Textarea::make('note')
                                    ->label('Примечание')
                                    ->required()
                            ])
                    ])
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultGroup('date')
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
                TextColumn::make('date')->label('Дата')->date('d.m.Y'),
                TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->wrap()
                    ->searchable()
                    ->sortable(),
                TextColumn::make('item.type.name')
                    ->label('Тип устройства')
                    ->wrap()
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

                TextColumn::make('cost')
                    ->label('Цена')
                    ->wrap()
                    ->numeric()
                    ->summarize(Sum::make()->label('Сумма')->numeric())
                    ->sortable(),

                TextColumn::make('note')
                    ->label('Примечание')
                    ->wrap()
                    ->sortable(),

                TextColumn::make('summa')
                    ->label('Сумма')
                    ->getStateUsing(function (Receipt $record) {
                        return $record->amount * $record->cost;
                    })
                    ->numeric()
//                    ->summarize(Sum::make('summa')->label('Сумма')->numeric())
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
//                Filter::make('date')
//                    ->form([
//                        DatePicker::make('date')->default(Carbon::today())->locale('uz'),
//                    ])->query(function ($query, array $data) {
//                        return $query->where('date', $data);
//                    })->columns(2),
            ],FiltersLayout::AboveContent)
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
