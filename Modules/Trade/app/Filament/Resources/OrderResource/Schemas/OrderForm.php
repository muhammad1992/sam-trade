<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Components\ToggleButtons;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Flex;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;

class OrderForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_id')
                    ->label('Клиент')
                    ->relationship('customer', 'name')
                    ->nullable()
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

//                Select::make('status')
//                    ->label('Статус')
//                    ->options(OrderStatusesEnum::getAllAsOptions())
//                    ->default(OrderStatusesEnum::NEW->value)
//                    ->required(),

                ToggleButtons::make('status')
                    ->label('Статус')
                    ->options(OrderStatusesEnum::getAllAsOptions())
                    ->colors(OrderStatusesEnum::getAllColors())
                    ->default(OrderStatusesEnum::NEW->value)
                    ->grouped(),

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

                    Section::make()
                        ->contained(false)
                        ->schema([
                            Select::make('warehouse_id')
                                ->label('С какого склада')
                                ->default(Warehouse::MainId)
                                ->options(Warehouse::query()->pluck('name', 'id'))
                                ->required(),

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

                                                            Select::make('currency_id')
                                                                ->label('Валюта')
                                                                ->default(Currency::UZS_ID)
                                                                ->relationship('currency', 'name')
                                                                ->reactive()
                                                                ->required(),

                                                            TextInput::make('cost')
                                                                ->label('Себестоимость')
                                                                ->numeric()
                                                                ->suffix(fn (Get $get)  => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                                                            TextInput::make('price')
                                                                ->label('Цена')
                                                                ->numeric()
                                                                ->suffix(fn (Get $get)  => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                                                            TextInput::make('sort_order')
                                                                ->default(1000)
                                                                ->label('Порядок сортировки')
                                                                ->numeric(),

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
                                                ->suffix(fn (Get $get)  => $get('../../currency_id') ? Currency::find($get('../../currency_id'))->name : '')
                                                ->debounce()
                                                ->required()
                                                ->minValue(0),
                                        ])
                                        ->columns(3)->columnSpanFull()
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columns(2),


                    Section::make()
                        ->contained(false)
                        ->schema([


                            Select::make('currency_id')
                                ->label('Валюта продажи')
                                ->default(Currency::UZS_ID)
                                ->reactive()
//                    ->afterStateUpdated(function ($state, Set $set, Get $get) {
//                        $item = DevicePart::find($get('item_id'));
//                        $currencyId = $state;
//                        $price = ($item && $currencyId) ? self::getPrice($item, $currencyId) : null;
//                        $set('price', $price);
//                    })
                                ->options(Currency::query()->pluck('name', 'id'))
                                ->required(),

                            TextInput::make('discount')
                                ->label('Сдача')
                                ->numeric()
                                ->suffix(fn(Get $get) => $get('currency_id') ? Currency::find($get('currency_id'))->name : '')
                                ->minValue(0)
                                ->debounce(1000),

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
                                ->columnSpanFull()
                        ])->columns(2),
                ])->from('2xl')->columnSpanFull()
            ])->columns(3);
    }

    public static function mutateFormDataBeforeFill(array $data): array
    {
        $salary = Order::find($data['id']);

        $data['year'] = $salary->date->format('Y');
        $data['month'] = $salary->date->format('n');

        return $data;
    }

    public static function mutateFormDataBeforeSaving(array $data): array
    {
        $year = $data['year'];
        $month = $data['month'];

        $data['date'] = $year . '-' . str_pad($month, 2, '0', STR_PAD_LEFT) . '-01';

        return $data;
    }
}
