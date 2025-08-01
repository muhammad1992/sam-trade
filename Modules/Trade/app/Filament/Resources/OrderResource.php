<?php

namespace Modules\Trade\Filament\Resources;

use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;
use Filament\Resources\Resource;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Filament\Support\Enums\TextSize;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Enums\FiltersLayout;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Table;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Pages\CreateOrder;
use Modules\Trade\Filament\Resources\OrderResource\Pages\EditOrder;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ViewOrder;
use Modules\Trade\Filament\Resources\OrderResource\RelationManagers;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;

class OrderResource extends Resource
{
    protected static ?string $model = Order::class;

    protected static ?string $navigationLabel = "Продажи";
    protected static ?string $modelLabel = 'Продажа';

    protected static ?string $label = 'Продажа';
    protected static ?string $pluralLabel = 'Продажи';

    protected static ?string $breadcrumb = 'Продажи';

    protected static string|\BackedEnum|null $navigationIcon = 'heroicon-o-shopping-cart';

    protected static string|\UnitEnum|null $navigationGroup = 'Торговля';

    protected static ?int $navigationSort = 1;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->label('Клиент')
                    ->relationship('customer', 'name')
                    ->required()
                    ->searchable()
                    ->preload()
                    ->createOptionForm([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('name')
                                    ->label('Имя')
                                    ->required(),

                                Toggle::make('status')
                                    ->label('Актив')
                                    ->default(true)
                                    ->inline(false)
                                    ->required(),

                                TextInput::make('phone')
                                    ->label('Телефон')
                                    ->tel(),

                                TextInput::make('email')
                                    ->label('Email')
                                    ->email(),

                                Textarea::make('address')
                                    ->label('Адрес')
                                    ->rows(3),

                                Textarea::make('note')
                                    ->label('Заметка')
                                    ->rows(3),
                            ])
                    ]),

                DatePicker::make('date')
                    ->label('Дата')
                    ->default(now())
                    ->required(),

                Select::make('status')
                    ->label('Статус')
                    ->options(OrderStatusesEnum::getAllAsOptions())
                    ->default(OrderStatusesEnum::NEW->value)
                    ->required(),

                Textarea::make('note')
                    ->label('Примечание')
                    ->columnSpan(2)
                    ->rows(3),

                TextEntry::make('contract_sum')
                    ->label(new HtmlString('&nbsp;'))
                    ->extraAttributes([
                        'class' => 'text-left font-bold',
                    ])
                    ->state(function (?Order $record, Get $get) {
                        $items = $get('items');
                        $total = 0;
                        foreach ($items as $item) {
                            if ($item['amount'] && $item['price']) {
                                $total += $item['amount'] * $item['price'];
                            }
                        }

                        $payments = $get('payments') ?? [];
                        $paid = 0;

                        foreach ($payments as $payment) {
                            $amount = (float)$payment['amount'] ?? 0;
                            if ($amount > 0) {
                                $currencyId = $payment['currency_id'] ?? 1;

                                if ($currencyId == Currency::UZS_ID) {
                                    $paid += $amount;
                                } elseif ($currencyId == Currency::USD_ID) {
                                    $currencyRate = (int)CurrencyRate::getRate(substr($payment['date'], 0, 10));
                                    $paid += ($amount * $currencyRate);
                                }
                            }
                        }

                        return new HtmlString('Сумма: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' . number_format($total, 0, thousands_separator: ' ') . ' сум' .
                            '<br> Оплачено: &nbsp;&nbsp;' . number_format($paid, 0, thousands_separator: ' ') . ' сум' .
                            '<br> Долг: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;' . number_format(($total - $paid), 0, thousands_separator: ' ') . ' сум');
                    }),

                Flex::make([
                    Fieldset::make('Товары')
                        ->schema([
                            Repeater::make('items')
                                ->addActionLabel('Добавить товар')
                                ->reactive()
                                ->relationship()
                                ->label(new HtmlString('&nbsp;'))
                                ->schema([
                                    Select::make('item_id')
                                        ->label('Товар')
                                        ->relationship('item', 'name')
                                        ->required()
                                        ->searchable()
                                        ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                            if ($state) {
                                                $item = Good::find($state);
                                                if ($item) {
                                                    $set('price', $item->price);
                                                }
                                            } else {
                                                $set('price', null);
                                            }
                                        })
                                        ->preload()
                                        ->createOptionForm([
                                            Grid::make(2)
                                                ->schema([
                                                    TextInput::make('name')
                                                        ->label('Название')
                                                        ->required(),

                                                    TextInput::make('sort_order')
                                                        ->default(1000)
                                                        ->label('Порядок сортировки')
                                                        ->numeric(),

                                                    TextInput::make('cost')
                                                        ->label('Себестоимость')
                                                        ->numeric()
                                                        ->suffix('сум'),

                                                    TextInput::make('price')
                                                        ->label('Цена')
                                                        ->numeric()
                                                        ->suffix('сум'),

                                                    Toggle::make('status')
                                                        ->label('Актив')
                                                        ->default(true)
                                                        ->required(),
                                                ])
                                        ]),

                                    TextInput::make('amount')
                                        ->label('Количество')
                                        ->debounce()
                                        ->numeric()
                                        ->required()
                                        ->minValue(0.01),

                                    TextInput::make('price')
                                        ->label('Цена')
                                        ->hint(function ($state) {
                                            if ($state) {
                                                return number_format($state, 0, '.', ' ');
                                            }
                                            return '';
                                        })
                                        ->numeric()
                                        ->debounce()
                                        ->required()
                                        ->minValue(0),
                                ])
                                ->columns(3)->columnSpanFull()
                        ]),

                    Fieldset::make('Платежи')
                        ->schema([
                            Repeater::make('payments')
                                ->relationship()
                                ->addActionLabel('Добавить платеж')
                                ->label(new HtmlString('&nbsp;'))
                                ->schema([
                                    DatePicker::make('date')
                                        ->label('Дата')
                                        ->default(now())
                                        ->required(),

                                    TextInput::make('amount')
                                        ->label('Сумма')
                                        ->numeric()
                                        ->required()
                                        ->debounce()
                                        ->hint(function ($state) {
                                            if ($state) {
                                                return number_format($state, 0, '.', ' ');
                                            }
                                            return '';
                                        })
                                        ->minValue(0),

                                    Select::make('currency_id')
                                        ->label('Валюта')
                                        ->default(Currency::UZS_ID)
                                        ->relationship('currency', 'name')
                                        ->required()
                                        ->searchable()
                                        ->preload(),

                                    Select::make('cashbox_id')
                                        ->label('Касса')
                                        ->default(Cashbox::DEFAULT_ID)
                                        ->relationship('cashbox', 'name')
                                        ->required()
                                        ->searchable()
                                        ->preload(),
                                ])
                                ->columns(4)->columnSpanFull()
                        ])
                ])->from('2xl')->columnSpanFull()
            ])->columns(3);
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

                TextColumn::make('items_sum_amount')
                    ->label('Количество товаров')
                    ->sum('items', 'amount'),

                TextColumn::make('summa')
                    ->label('Сумма')
                    ->alignRight()
                    ->numeric(),

                TextColumn::make('paid')
                    ->label('Оплачено')
                    ->alignRight()
                    ->numeric(),

                TextColumn::make('debt')
                    ->label('Долг')
                    ->alignRight()
                    ->sortable()
                    ->numeric(),

                SelectColumn::make('status')
                    ->label('Статус')
                    ->options(OrderStatusesEnum::getAllAsOptions())
                    ->sortable(),
            ])
            ->filters([
                Filter::make('date')
                    ->schema([
                        DatePicker::make('date_from')
                            ->label('Дата с')
                            ->placeholder('Выберите дату'),
                        DatePicker::make('date_to')
                            ->label('Дата по')
                            ->placeholder('Выберите дату'),
                    ])
                    ->query(function ($query, $data) {
                        if (!empty($data['date_from'])) {
                            $query->whereDate('date', '>=', $data['date_from']);
                        }

                        if (!empty($data['date_to'])) {
                            $query->whereDate('date', '<=', $data['date_to']);
                        }

                        return $query;
                    }),

                Filter::make('customer_id')
                    ->schema([
                        Select::make('customer_id')
                            ->relationship('customer', 'name')
                            ->label('Клиент')
                            ->placeholder('Выберите клиента')
                            ->searchable()
                            ->preload()
                    ])
                    ->query(function ($query, $data) {
                        if (!$data['customer_id']) return $query;

                        return $query->where('customer_id', $data['customer_id']);
                    }),

                Filter::make('item_ids')
                    ->schema([
                        Select::make('item_ids')
                            ->relationship('items.item', 'name')
                            ->label('Товар')
                            ->multiple()
                            ->preload()
                            ->searchable()
                            ->placeholder('Выберите товар')
                    ])
                    ->query(function ($query, $data) {
                        if (!empty($data['item_ids'])) {

                            return $query->whereHas('items', function ($query) use ($data) {
                                $query->whereIn('item_id', $data['item_ids']);
                            });
                        }
                    }),
            ], FiltersLayout::AboveContentCollapsible)
            ->defaultSort('date', 'desc')
            ->defaultKeySort()
            ->recordActions([
                ViewAction::make(),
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
            RelationManagers\ItemsRelationManager::class,
            RelationManagers\PaymentsRelationManager::class,
        ];
    }

    public static function infolist(Schema $schema): Schema
    {
        return $schema
            ->schema([
                Section::make('Информация о заказе')
                    ->schema([

                        TextEntry::make('customer.name')
                            ->label('Клиент')
                            ->columnSpan(2),

                        TextEntry::make('date')
                            ->label('Дата')
                            ->date(),

                        TextEntry::make('note')
                            ->label('Примечание')
                            ->columnSpan(2),

                        TextEntry::make('status')
                            ->formatStateUsing(fn($state) => $state->label())
                            ->label('Статус')
                            ->badge()
                            ->color(fn($state) => match ($state) {
                                OrderStatusesEnum::NEW => 'primary',
                                OrderStatusesEnum::PROCESSING => 'warning',
                                OrderStatusesEnum::COMPLETED => 'success',
                                default => 'gray',
                            }),
                    ])
                    ->columns(3),

                Section::make('Финансовая информация')
                    ->schema([

                        TextEntry::make('summa')
                            ->label('Сумма')
                            ->badge()
                            ->color('info')
                            ->size(TextSize::Large)
                            ->numeric(),

                        TextEntry::make('paid')
                            ->label('Оплачено')
                            ->badge()
                            ->color('success')
                            ->size(TextSize::Large)
                            ->numeric(),

                        TextEntry::make('debt')
                            ->label('Долг')
                            ->badge()
                            ->color(fn($state) => $state > 0 ? 'danger' : null)
                            ->size(TextSize::Large)
                            ->numeric(),
                    ])
                    ->columns(3),
            ]);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListOrders::route('/'),
            'create' => CreateOrder::route('/create'),
            'edit' => EditOrder::route('/{record}/edit'),
            'view' => ViewOrder::route('/{record}'),
        ];
    }
}
