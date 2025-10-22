<?php

namespace Modules\Trade\Filament\Resources\Payments\Schemas;

use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;

class PaymentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Информация о платеже')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                Select::make('customer_id')
                                    ->label('Клиент')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->options(fn() => Customer::query()->orderBy('name')->pluck('name', 'id'))
                                    ->reactive()
                                    ->afterStateUpdated(fn(callable $set) => $set('order_id', null)),

                                Select::make('order_id')
                                    ->label('Заказ (необязательно)')
                                    ->searchable()
                                    ->preload()
                                    ->options(function (callable $get) {
                                        $customerId = $get('customer_id');
                                        if (!$customerId) {
                                            return [];
                                        }
                                        return Order::where('customer_id', $customerId)
                                            ->orderBy('date', 'desc')
                                            ->get()
                                            ->mapWithKeys(fn($order) => [
                                                $order->id => "Заказ #{$order->id} ({$order->date->format('d.m.Y')})"
                                            ]);
                                    })
                                    ->placeholder('Общий платеж (без привязки к заказу)'),
                            ]),

                        Grid::make(3)
                            ->schema([
                                DatePicker::make('date')
                                    ->label('Дата')
                                    ->required()
                                    ->default(now())
                                    ->native(false),

                                TextInput::make('amount')
                                    ->label('Сумма')
                                    ->required()
                                    ->numeric()
                                    ->debounce()
                                    ->hint(fn($state) => $state ? number_format($state, 0, '.', ' ') : '')
                                    ->minValue(0)
                                    ->step(0.01)
                                    ->placeholder('0.00'),

                                Select::make('currency_id')
                                    ->label('Валюта')
                                    ->required()
                                    ->options(fn() => Currency::all()->pluck('name', 'id'))
                                    ->default(Currency::UZS_ID),
                            ]),

                        Grid::make(1)
                            ->schema([
                                Select::make('cashbox_id')
                                    ->label('Касса')
                                    ->required()
                                    ->searchable()
                                    ->preload()
                                    ->options(fn() => Cashbox::all()->pluck('name', 'id')),
                            ]),

                        Textarea::make('note')
                            ->label('Описание')
                            ->rows(3)
                            ->placeholder('Добавьте описание платежа...'),
                    ]),
            ]);
    }
}
