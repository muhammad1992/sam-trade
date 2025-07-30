<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Fieldset;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Filament\Resources\OrderResource\Pages\CreateOrder;
use Modules\Trade\Filament\Resources\OrderResource\Pages\EditOrder;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ViewOrder;
use Filament\Forms;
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

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static string | \UnitEnum | null $navigationGroup = 'Торговля';

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->label('Клиент')
                    ->relationship('customer', 'name')
                    ->required()
                    ->searchable()
                    ->preload(),

                DatePicker::make('date')
                    ->label('Дата')
                    ->default(now())
                    ->required(),

                Select::make('status')
                    ->label('Статус')
                    ->options([
                        'new' => 'Новый',
                        'processing' => 'В обработке',
                        'completed' => 'Завершен',
                        'cancelled' => 'Отменен',
                    ])
                    ->required(),

                Textarea::make('note')
                    ->label('Примечание')
                    ->columnSpanFull(),


                Flex::make([

                    Fieldset::make('Товары')
                        ->schema([
                            Repeater::make('items')
                                ->relationship()
                                ->label('')
                                ->schema([
                                    Select::make('item_id')
                                        ->label('Товар')
                                        ->relationship('item', 'name')
                                        ->required()
                                        ->searchable()
                                        ->preload(),

                                    TextInput::make('amount')
                                        ->label('Количество')
                                        ->numeric()
                                        ->required()
                                        ->minValue(0.01),

                                    TextInput::make('price')
                                        ->label('Цена')
                                        ->numeric()
                                        ->required()
                                        ->minValue(0),
                                ])
                                ->columns(3)->columnSpanFull()
                            ]),

                    Fieldset::make('Платежи')
                        ->schema([
                            Repeater::make('payments')
                                ->relationship()
                                ->label('')
                                ->schema([
                                    DatePicker::make('date')
                                        ->label('Дата')
                                        ->default(now())
                                        ->required(),

                                    TextInput::make('amount')
                                        ->label('Сумма')
                                        ->numeric()
                                        ->required()
                                        ->minValue(0),

                                    Select::make('currency_id')
                                        ->label('Валюта')
                                        ->relationship('currency', 'name')
                                        ->required()
                                        ->searchable()
                                        ->preload(),

                                    Select::make('cashbox_id')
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
                TextColumn::make('date')
                    ->label('Дата')
                    ->date()
                    ->sortable(),

                TextColumn::make('customer.name')
                    ->label('Клиент')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('status')
                    ->label('Статус')
                    ->badge()
                    ->color(fn (string $state): string => match ($state) {
                        'new' => 'gray',
                        'processing' => 'warning',
                        'completed' => 'success',
                        'cancelled' => 'danger',
                    }),

                TextColumn::make('items_sum_amount')
                    ->label('Количество товаров')
                    ->sum('items', 'amount'),

                TextColumn::make('items_sum_price')
                    ->label('Общая сумма')
                    ->sum('items', 'price')
                    ->money('RUB'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Статус')
                    ->options([
                        'new' => 'Новый',
                        'processing' => 'В обработке',
                        'completed' => 'Завершен',
                        'cancelled' => 'Отменен',
                    ]),
            ])
            ->recordActions([
                EditAction::make(),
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
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
            'view' => ViewOrder::class::route('/{record}'),
        ];
    }
}
