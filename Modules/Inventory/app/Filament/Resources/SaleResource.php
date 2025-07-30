<?php

namespace Modules\Inventory\Filament\Resources;

use Filament\Schemas\Schema;
use Filament\Forms\Components\Textarea;
use Filament\Schemas\Components\Fieldset;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Modules\Inventory\Filament\Resources\SalesResource\Pages\ListSale;
use Modules\Inventory\Filament\Resources\SalesResource\Pages\ViewSale;
use App\Models\CurrencyInnerRate;
use Filament\Forms;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Resources\Resource;
use Filament\Support\Enums\Alignment;
use Filament\Tables;
use Filament\Tables\Table;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Filament\Resources\SalesResource\Pages;
use Modules\Inventory\Models\Sale;
use Modules\Inventory\Models\Item;
use Modules\Repair\Models\DeviceType;

class SaleResource extends Resource
{
    protected static ?string $model = Sale::class;

    protected static ?string $navigationLabel = "Продажи";

    protected static ?string $modelLabel = 'Продажи';

    protected static ?string $breadcrumb = 'Продажи';

    protected static string | \BackedEnum | null $navigationIcon = 'heroicon-o-rectangle-stack';

    protected static string | \UnitEnum | null $navigationGroup = 'Склад';
    protected static ?int $navigationSort = 5;

    public static function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('type_id')
                    ->label('Тип устройства')
                    ->searchable()
                    ->reactive()
                    ->options(DeviceType::all()->pluck('name', 'id'))
                    ->afterStateUpdated(fn(callable $set) => $set('item_id', null))
                    ->default(fn($record) => $record?->item?->type_id),
                Select::make('item_id')
                    ->relationship('item', 'name')
                    ->label('Запчасть')
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        $totalSum = 0;

                        $item = Item::find($state);

                        if ($get('date') != '' && $item) {
                            $currencyId = $get('currency_id') ?? 1;

                            if ($currencyId == Currency::USD_ID) {
                                $totalSum = $item->price;
                            } elseif ($currencyId == Currency::UZS_ID) {
                                $currencyRate = (int)CurrencyInnerRate::getRate($get('date'));
                                $totalSum = $item->price * $currencyRate;
                            }
                        }

                        $set('price', $totalSum);
                    })
                    ->reactive()
                    ->options(function (callable $get) {
                        $typeId = $get('type_id');
                        if (!$typeId) {
                            return [];
                        }
                        return DeviceType::find($typeId)->parts()
                            ->select('goods.id', 'goods.name')
                            ->pluck('name', 'id');
                    })
                    ->required(),
                Select::make('warehouse_id')
                    ->label('Склад')
                    ->relationship('warehouse', 'name')
                    ->required(),
                TextInput::make('amount')
                    ->label('Количество')
                    ->default(1)
                    ->numeric()
                    ->required()
                    ->reactive(),
                TextInput::make('price')
                    ->label('Цена')
                    ->numeric(2, ',', ' ')
                    ->required()
                    ->reactive(),

                Select::make('currency_id')
                    ->label('Валюта')
                    ->default(Currency::UZS_ID)
                    ->reactive()
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        $totalSum = 0;

                        $item = Item::find($get('item_id'));

                        if ($get('date') != '' && $item) {
                            $currencyId = $get('currency_id') ?? 1;

                            if ($currencyId == Currency::USD_ID) {
                                $totalSum = $item->price;
                            } elseif ($currencyId == Currency::UZS_ID) {
                                $currencyRate = (int)CurrencyInnerRate::getRate($get('date'));
                                $totalSum = $item->price * $currencyRate;
                            }
                        }

                        $set('price', $totalSum);
                    })
                    ->options(Currency::query()->pluck('name', 'id'))
                    ->required(),

                DatePicker::make('date')
                    ->label('Дата создания')
                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                        $totalSum = 0;

                        $item = Item::find($get('item_id'));

                        if ($get('date') != '' && $item) {
                            $currencyId = $get('currency_id') ?? 1;

                            if ($currencyId == Currency::USD_ID) {
                                $totalSum = $item->price;
                            } elseif ($currencyId == Currency::UZS_ID) {
                                $currencyRate = (int)CurrencyInnerRate::getRate($get('date'));
                                $totalSum = $item->price * $currencyRate;
                            }
                        }

                        $set('price', $totalSum);
                    })
                    ->native(false)
                    ->reactive()
                    ->default(date('Y-m-d'))
                    ->required(),
                Textarea::make('note')
                    ->label('Примечание'),

                Placeholder::make('total_sum')
                    ->label('')
                    ->content(function ($get) {
                        $totalSum = 0;
                        $amount = $get('amount') ?? 0;
                        $price = $get('price') ?? 0;
                        if ($amount > 0 && $price > 0 && $get('date') != '') {
                            $currencyId = $get('currency_id') ?? 1;

                            if ($currencyId == Currency::UZS_ID) {
                                $totalSum = $amount * $price;
                            } elseif ($currencyId == Currency::USD_ID) {
                                $currencyRate = (int)CurrencyRate::getRate($get('date'));
                                $totalSum = $amount * $price * $currencyRate;
                            }
                        }

                        return "Сумма: " . number_format($totalSum, 0, '.', ' ');
                    })
                    ->extraAttributes([
                        'class' => 'text-right font-bold',
                    ]),

                Fieldset::make('Оплата')
                    ->schema([
                        Repeater::make('payments')
                            ->label('')
                            ->relationship('payments')
                            ->addActionLabel('Добавить')
                            ->addActionAlignment(Alignment::Start)
                            ->reorderable(false)
                            ->reactive()
                            ->columnSpan(4)
                            ->columns(4)
                            ->schema([
                                TextInput::make('amount')
                                    ->label('Сумма')
                                    ->numeric()
                                    ->debounce()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $totalSum = 0;
                                        $amount = $get('amount') ?? 0;

                                        if ($amount > 0 && $get('date') != '') {
                                            $currencyId = $get('currency_id') ?? 1;

                                            if ($currencyId == Currency::UZS_ID) {
                                                $totalSum += $amount;
                                            } elseif ($currencyId == Currency::USD_ID) {
                                                $currencyRate = (int)CurrencyRate::getRate($get('date'));
                                                $totalSum += $amount * $currencyRate;
                                            }
                                        }

                                        $set('amount_uzs', $totalSum);
                                    })
                                    ->required(),

                                TextInput::make('amount_uzs')
                                    ->label('amount uzs')
                                    ->numeric()
                                    ->hidden()
                                    ->reactive()
                                    ->required(),

                                Select::make('currency_id')
                                    ->label('Валюта')
                                    ->default(Currency::UZS_ID)
                                    ->reactive()
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $totalSum = 0;
                                        $amount = $get('amount') ?? 0;

                                        if ($amount > 0 && $get('date') != '') {
                                            $currencyId = $get('currency_id') ?? 1;

                                            if ($currencyId == Currency::UZS_ID) {
                                                $totalSum += $amount;
                                            } elseif ($currencyId == Currency::USD_ID) {
                                                $currencyRate = (int)CurrencyRate::getRate($get('date'));
                                                $totalSum += $amount * $currencyRate;
                                            }
                                        }

                                        $set('amount_uzs', $totalSum);
                                    })
                                    ->options(Currency::query()->pluck('name', 'id'))
                                    ->required(),

                                Select::make('cashbox_id')
                                    ->label('Касса')
                                    ->reactive()
                                    ->default(Cashbox::DEFAULT_ID)
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $totalSum = 0;
                                        $amount = $get('amount') ?? 0;

                                        if ($amount > 0 && $get('date') != '') {
                                            $currencyId = $get('currency_id') ?? 1;

                                            if ($currencyId == Currency::UZS_ID) {
                                                $totalSum += $amount;
                                            } elseif ($currencyId == Currency::USD_ID) {
                                                $currencyRate = (int)CurrencyRate::getRate($get('date'));
                                                $totalSum += $amount * $currencyRate;
                                            }
                                        }

                                        $set('amount_uzs', $totalSum);
                                    })
                                    ->options(fn() => Cashbox::query()->pluck('name', 'id'))
                                    ->required(),

                                DatePicker::make('date')
                                    ->native(false)
                                    ->label('Дата')
                                    ->default(date('Y-m-d'))
                                    ->afterStateUpdated(function ($state, callable $set, callable $get) {
                                        $totalSum = 0;
                                        $amount = $get('amount') ?? 0;

                                        if ($amount > 0 && $get('date') != '') {
                                            $currencyId = $get('currency_id') ?? 1;

                                            if ($currencyId == Currency::UZS_ID) {
                                                $totalSum += $amount;
                                            } elseif ($currencyId == Currency::USD_ID) {
                                                $currencyRate = (int)CurrencyRate::getRate($get('date'));
                                                $totalSum += $amount * $currencyRate;
                                            }
                                        }

                                        $set('amount_uzs', $totalSum);
                                    })
                                    ->reactive()
                                    ->required(),


                                Placeholder::make('total_sum')
                                    ->label('')
                                    ->content(function ($get) {
                                        $totalSum = 0;
                                        $amount = $get('amount') ?? 0;
                                        if ($amount > 0 && $get('date') != '') {
                                            $currencyId = $get('currency_id') ?? 1;

                                            if ($currencyId == Currency::UZS_ID) {
                                                $totalSum += $amount;
                                            } elseif ($currencyId == Currency::USD_ID) {
                                                $currencyRate = (int)CurrencyRate::getRate($get('date'));
                                                $totalSum += $amount * $currencyRate;
                                            }
                                        }

                                        return "Сумма платежа: " . number_format($totalSum, 0, '.', ' ');
                                    })
                                    ->columnSpan(4)
                                    ->extraAttributes([
                                        'class' => 'text-right font-bold',
                                    ]),
                            ]),

                        Placeholder::make('payment_total_sum')
                            ->label('')
                            ->content(function ($get) {
                                $payments = $get('payments') ?? [];
                                $totalSum = array_sum(array_map(fn($payment) => $payment['amount_uzs'] ?? $payment['amount'] ?? 0, $payments));

                                return "Общая сумма платежа: " . number_format($totalSum, 0, '.', ' ');
                            })
                            ->columnSpan(4)
                            ->extraAttributes([
                                'class' => 'text-right font-bold',
                            ])
                    ])->columns(2)->columnSpan(3),

            ]);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('date')
                    ->label('Дата создания')
                    ->date()
                    ->sortable(),
                TextColumn::make('item.deviceType.name')
                    ->label('Тип устройства')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('item.name')
                    ->label('Запчасть')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('amount')
                    ->label('Количество')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('price')
                    ->label('Цена')
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Склад')
                    ->numeric()
                    ->sortable(),
                TextColumn::make('note')
                    ->label('Примечание')
                    ->numeric()
                    ->sortable(),
//                Tables\Columns\TextColumn::make('created_at')
//                    ->dateTime()
//                    ->sortable()
//                    ->toggleable(isToggledHiddenByDefault: true),
//                Tables\Columns\TextColumn::make('updated_at')
//                    ->dateTime()
//                    ->sortable()
//                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                //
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
            'index' => ListSale::route('/'),
//            'create' => Pages\CreateSale::route('/create'),
//            'edit' => Pages\EditSale::route('/{record}/edit'),
            'view' => ViewSale::class::route('/{record}'),
        ];
    }
}
