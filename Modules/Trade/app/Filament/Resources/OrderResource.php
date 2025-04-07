<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Forms;
use Filament\Forms\Components\Fieldset;
use Filament\Forms\Components\Split;
use Filament\Forms\Form;
use Filament\Resources\Resource;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\Customer;
use Modules\Trade\Filament\Resources\OrderResource\Pages;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationLabel = "Продажи";

    protected static ?string $modelLabel = 'Продажи';

    protected static ?string $label = 'Продажа';
    protected static ?string $pluralLabel = 'Продажи';

    protected static ?string $breadcrumb = 'Продажи';

    protected static ?string $navigationIcon = 'heroicon-o-shopping-cart';

    protected static ?string $navigationGroup = 'Торговля';

    public static function form(Form $form): Form
    {
        return $form
            ->schema([
                Forms\Components\Select::make('customer_id')
                    ->label('Клиент')
                    ->relationship('customer', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                Forms\Components\DatePicker::make('date')
                    ->label('Дата')
                    ->default(now())
                    ->required(),

                Forms\Components\Select::make('status')
                    ->label('Статус')
                    ->options([
                        'new' => 'Новый',
                        'processing' => 'В обработке',
                        'completed' => 'Завершен',
                        'cancelled' => 'Отменен',
                    ])
                    ->required(),

                Forms\Components\Textarea::make('note')
                    ->label('Примечание')
                    ->columnSpanFull(),


                Split::make([

                    Forms\Components\Fieldset::make('Товары')
                        ->schema([
                            Forms\Components\Repeater::make('items')
                                ->relationship()
                                ->label('')
                                ->schema([
                                    Forms\Components\Select::make('item_id')
                                        ->label('Товар')
                                        ->relationship('item', 'name')
                                        ->required()
                                        ->searchable()
                                        ->preload(),

                                    Forms\Components\TextInput::make('amount')
                                        ->label('Количество')
                                        ->numeric()
                                        ->required()
                                        ->minValue(0.01),

                                    Forms\Components\TextInput::make('price')
                                        ->label('Цена')
                                        ->numeric()
                                        ->required()
                                        ->minValue(0),
                                ])
                                ->columns(3)->columnSpanFull()
                            ]),

                    Forms\Components\Fieldset::make('Платежи')
                        ->schema([
                            Forms\Components\Repeater::make('payments')
                                ->relationship()
                                ->label('')
                                ->schema([
                                    Forms\Components\DatePicker::make('date')
                                        ->label('Дата')
                                        ->default(now())
                                        ->required(),

                                    Forms\Components\TextInput::make('amount')
                                        ->label('Сумма')
                                        ->numeric()
                                        ->required()
                                        ->minValue(0),

                                    Forms\Components\Select::make('currency_id')
                                        ->label('Валюта')
                                        ->relationship('currency', 'name')
                                        ->required()
                                        ->searchable()
                                        ->preload(),

                                    Forms\Components\Select::make('cashbox_id')
                                        ->label('Касса')
                                        ->relationship('cashbox', 'name')
                                        ->required()
                                        ->searchable()
                                        ->preload(),
                                ])
                                ->columns(4)->columnSpanFull()
                        ])
                    ])->from('md')->columnSpanFull()
            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                Tables\Columns\TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                Tables\Columns\TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->searchable()
                    ->sortable(),

                Tables\Columns\TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'gray',
                        'processing' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                    }),

                Tables\Columns\TextColumn::make('items_sum_amount')
                    ->label('Количество товаров')
                    ->sum('items', 'amount'),

                Tables\Columns\TextColumn::make('items_sum_price')
                    ->label('Общая сумма')
                    ->sum('items', 'price')
                    ->money('RUB'),
            ])
            ->filters([
                Tables\Filters\SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'new' => 'Новый',
                        'processing' => 'В обработке',
                        'completed' => 'Завершен',
                        'cancelled' => 'Отменен',
                    ]),
            ])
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
            'index' => Pages\ListOrders::route('/'),
            'create' => Pages\CreateOrder::route('/create'),
            'edit' => Pages\EditOrder::route('/{record}/edit'),
            'view' => Pages\ViewOrder::class::route('/{record}'),
        ];
    }
}
