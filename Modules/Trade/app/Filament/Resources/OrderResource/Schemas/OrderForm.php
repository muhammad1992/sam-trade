<?php

namespace Modules\Trade\Filament\Resources\OrderResource\Schemas;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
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
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Models\Warehouse;
use Modules\Repair\Models\Device;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Item;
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
                            ]),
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
                    ->rows(4),

                Hidden::make('contract_sum_refresh')
                    ->default(0)
                    ->dehydrated(false),

                TextEntry::make('contract_sum')
                    ->label(new HtmlString('&nbsp;'))
                    ->extraAttributes([
                        'class' => 'text-left font-bold',
                    ])
                    ->beforeLabel(
                        Action::make('refresh')
                            ->label('Пересчитать')
                            ->icon(Heroicon::OutlinedArrowPath)
                            ->action(function (Get $get, Set $set) {
                                $set('contract_sum_refresh', (int) ($get('contract_sum_refresh') ?? 0) + 1);
                            })
                    )
                    ->state(function (Get $get) {
                        // create dependency on the hidden refresh toggle so clicking the action re-evaluates
                        $get('contract_sum_refresh');

                        return self::buildSummaryHtml($get);
                    }),

                Flex::make([

                    Section::make()
                        ->contained(false)
                        ->schema([
                            Grid::make(2)
                                ->columnSpanFull()
                                ->schema([
                                    Select::make('warehouse_id')
                                        ->label('С какого склада')
                                        ->default(Warehouse::MainId)
                                        ->options(Warehouse::query()->pluck('name', 'id'))
                                        ->reactive()
                                        ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                            $items = $get('items') ?? [];
                                            foreach ($items as $index => $item) {
                                                $set("items.$index.warehouse_id", $state);
                                            }
                                        })
                                        ->required(),

                                    TextInput::make('barcode_scanner')
                                        ->label('Сканируйте штрих-код')
                                        ->placeholder('Штрих-код...')
                                        ->dehydrated(false)
                                        ->live()
                                        ->extraInputAttributes([
                                            'x-on:keydown.enter.prevent' => '',
                                            'class' => 'barcode-global-input',
                                        ])
                                        ->extraAlpineAttributes([
                                            'x-init' => "
                                                if (!window._orderBarcodeListenerAdded) {
                                                    window._orderBarcodeListenerAdded = true;
                                                    let scanBuffer = '';
                                                    let scanTimeout = null;
                                                    const wire = \$wire;
                                                    document.addEventListener('keydown', (e) => {
                                                        if (document.activeElement?.classList?.contains('barcode-global-input')) return;
                                                        if (e.key === 'Enter' && scanBuffer.length > 0) {
                                                            e.preventDefault();
                                                            wire.set('data.barcode_scanner', scanBuffer);
                                                            scanBuffer = '';
                                                            clearTimeout(scanTimeout);
                                                            return;
                                                        }
                                                        if (e.key.length === 1) {
                                                            scanBuffer += e.key;
                                                            clearTimeout(scanTimeout);
                                                            scanTimeout = setTimeout(() => { scanBuffer = ''; }, 200);
                                                        }
                                                    });
                                                }
                                            ",
                                        ])
                                        ->afterStateUpdated(function ($state, Get $get, Set $set) {
                                            if (empty($state)) {
                                                return;
                                            }

                                            $barcode = trim($state);
                                            $set('barcode_scanner', '');

                                            $device = Device::where('barcode', $barcode)->first();
                                            $items = $get('items') ?? [];

                                            // Bo'sh row'larni olib tashlash
                                            $items = array_filter($items, fn ($item) => ! empty($item['item_id']));

                                            // Duplicate barcode tekshirish
                                            foreach ($items as $existingItem) {
                                                $existingBarcodes = array_map('trim', explode(',', $existingItem['barcodes'] ?? ''));
                                                if (in_array($barcode, $existingBarcodes, true)) {
                                                    return;
                                                }
                                            }

                                            if ($device) {
                                                // Bir xil item_id mavjud bo'lsa — soni +1, barcode qo'shiladi
                                                $found = false;
                                                foreach ($items as $key => $existingItem) {
                                                    if (isset($existingItem['item_id']) && (int) $existingItem['item_id'] === (int) $device->model_id) {
                                                        $newAmount = ((float) ($existingItem['amount'] ?? 1)) + 1;
                                                        $existingBarcodes = $existingItem['barcodes'] ?? '';
                                                        $newBarcodes = $existingBarcodes ? $existingBarcodes.', '.$barcode : $barcode;

                                                        $set("items.{$key}.amount", $newAmount);
                                                        $set("items.{$key}.barcodes", $newBarcodes);
                                                        $found = true;

                                                        break;
                                                    }
                                                }

                                                if (! $found) {
                                                    $item = Item::find($device->model_id);
                                                    $orderCurrencyId = (int) ($get('currency_id') ?? Currency::UZS_ID);
                                                    $orderDate = $get('date') ?? now()->format('Y-m-d');

                                                    $price = $item ? OrderForm::convertPrice(
                                                        (float) $item->price,
                                                        (int) $item->currency_id,
                                                        $orderCurrencyId,
                                                        $orderDate
                                                    ) : 0;

                                                    $items[] = [
                                                        'item_id' => $device->model_id,
                                                        'amount' => 1,
                                                        'price' => $price,
                                                        'item_price' => $item?->price,
                                                        'item_currency_id' => $item?->currency_id,
                                                        'warehouse_id' => $get('warehouse_id') ?? Warehouse::MainId,
                                                        'barcodes' => $barcode,
                                                    ];
                                                    $set('items', $items);
                                                }
                                            } else {
                                                $items[] = [
                                                    'item_id' => null,
                                                    'amount' => 1,
                                                    'price' => 0,
                                                    'warehouse_id' => $get('warehouse_id') ?? Warehouse::MainId,
                                                    'barcodes' => $barcode,
                                                ];
                                                $set('items', $items);
                                            }
                                        }),
                                ]),

                            Fieldset::make('Товары')
                                ->schema([
                                    Repeater::make('items')
                                        ->addActionLabel('Добавить товар')
                                        ->debounce()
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
                                                        $item = Item::find($state);
                                                        if ($item) {
                                                            // Save original price and currency from Item into hidden fields
                                                            $set('item_price', $item->price);
                                                            $set('item_currency_id', $item->currency_id);

                                                            // Determine current order currency and date
                                                            $orderCurrencyId = $get('../../currency_id');
                                                            $orderDate = $get('../../date') ?? now()->format('Y-m-d');
                                                            //                                                            $orderDate = is_string($orderDate) ? substr($orderDate, 0, 10) : (string)$orderDate;

                                                            // Convert and set the visible price in order currency
                                                            $price = OrderForm::convertPrice((float) $item->price, (int) $item->currency_id, (int) $orderCurrencyId, $orderDate);
                                                            $set('price', $price);
                                                        }
                                                    } else {
                                                        $set('price', null);
                                                        $set('item_price', null);
                                                        $set('item_currency_id', null);
                                                    }
                                                })
                                                ->columnSpan(3)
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
                                                                ->suffix(fn (Get $get) => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                                                            TextInput::make('price')
                                                                ->label('Цена')
                                                                ->numeric()
                                                                ->suffix(fn (Get $get) => $get('currency_id') ? Currency::find($get('currency_id'))->name : ''),

                                                            TextInput::make('sort_order')
                                                                ->default(1000)
                                                                ->label('Порядок сортировки')
                                                                ->numeric(),

                                                            Toggle::make('status')
                                                                ->label('Актив')
                                                                ->default(true)
                                                                ->required(),
                                                        ]),
                                                ]),

                                            TextInput::make('amount')
                                                ->label('Количество')
                                                ->debounce()
                                                ->numeric()
                                                ->required()
                                                ->minValue(0.01),

                                            Hidden::make('item_price')
                                                ->dehydrated(false),

                                            Hidden::make('item_currency_id')
                                                ->dehydrated(false),

                                            TextInput::make('price')
                                                ->label('Цена')
                                                ->hint(function ($state) {
                                                    if ($state) {
                                                        return number_format($state, 0, '.', ' ');
                                                    }

                                                    return '';
                                                })
                                                ->columnSpan(2)
                                                ->numeric()
                                                ->suffix(fn (Get $get) => $get('../../currency_id') ? Currency::find($get('../../currency_id'))->name : '')
                                                ->debounce()
                                                ->required()
                                                ->minValue(0),

                                            // warehouse_id
                                            Select::make('warehouse_id')
                                                ->label('С какого склада')
                                                ->relationship('warehouse', 'name')
                                                ->default(fn (Get $get) => $get('../../warehouse_id') ?? Warehouse::MainId)
                                                ->columnSpan(3)
                                                ->required(),

                                            TextInput::make('barcodes')
                                                ->label('Штрих-код')
                                                ->columnSpan(3)
                                                ->afterStateHydrated(function (Set $set, $record) {
                                                    if ($record && method_exists($record, 'devices')) {
                                                        $barcodes = $record->devices->pluck('barcode')->implode(', ');
                                                        $set('barcodes', $barcodes);
                                                    }
                                                }),
                                        ])
                                        ->columns(6)->columnSpanFull(),
                                ])
                                ->columnSpanFull(),
                        ])
                        ->columns(2),

                    Section::make()
                        ->contained(false)
                        ->schema([

                            Select::make('currency_id')
                                ->selectablePlaceholder(false)
                                ->label('Валюта продажи')
                                ->default(Currency::UZS_ID)
                                ->reactive()
                                ->afterStateUpdated(function ($state, Set $set, Get $get) {
                                    $items = $get('items') ?? [];
                                    $date = $get('date') ?? now()->format('Y-m-d');
                                    //                                    $date = is_string($date) ? substr($date, 0, 10) : (string)$date;

                                    foreach ($items as $index => $item) {
                                        $item_id = isset($item['item_id']) ? (int) $item['item_id'] : null;
                                        if (! $item_id) {
                                            continue;
                                        }
                                        $item = Item::find($item_id);
                                        if (! $item) {
                                            continue;
                                        }
                                        $itemPrice = isset($item['item_price']) ? (float) $item['item_price'] : $item->price;
                                        $itemCurrencyId = isset($item['item_currency_id']) ? (int) $item['item_currency_id'] : $item->currency_id;
                                        if ($itemPrice !== null && $itemCurrencyId) {
                                            $converted = OrderForm::convertPrice($itemPrice, $itemCurrencyId, (int) $state, $date);
                                            $set("items.$index.price", $converted);
                                        }
                                    }
                                })
                                ->options(Currency::query()->pluck('name', 'id'))
                                ->required(),

                            TextInput::make('discount')
                                ->label('Сделана уступка')
                                ->numeric()
                                ->default(0)
                                ->dehydrateStateUsing(function ($state) {
                                    return ($state === null || $state === '' || ! is_numeric($state)) ? 0 : (float) $state;
                                })
                                ->hint(function ($state) {
                                    if ($state) {
                                        return number_format($state, 0, ',', ' ');
                                    }

                                    return '';
                                })
                                ->suffix(fn (Get $get) => $get('currency_id') ? Currency::find($get('currency_id'))->name : '')
                                ->minValue(0)
                                ->debounce(),

                            Fieldset::make('Платежи')
                                ->schema([
                                    Repeater::make('payments')
                                        ->relationship()
                                        ->reactive()
                                        ->addActionLabel('Добавить платеж')
                                        ->label(new HtmlString('&nbsp;'))
                                        ->schema([
                                            DatePicker::make('date')
                                                ->label('Дата')
                                                ->reactive()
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
                                                ->default(fn (Get $get) => $get('../../currency_id') ?? Currency::UZS_ID)
                                                ->relationship('currency', 'name')
                                                ->required()
                                                ->reactive()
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
                                        ->columns(4)->columnSpanFull(),
                                ])
                                ->columnSpanFull(),

                            Fieldset::make('Сдача')
                                ->schema([
                                    Repeater::make('changes')
                                        ->relationship()
                                        ->reactive()
                                        ->addActionLabel('Добавить сдачу')
                                        ->label(new HtmlString('&nbsp;'))
                                        ->schema([
                                            DatePicker::make('date')
                                                ->label('Дата')
                                                ->reactive()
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
                                                ->default(fn (Get $get) => $get('../../currency_id') ?? Currency::UZS_ID)
                                                ->relationship('currency', 'name')
                                                ->required()
                                                ->reactive()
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
                                        ->afterStateUpdated(function (Get $get, Set $set, ?array $state) {
                                            // Recompute amount_uzs for each row whenever repeater state changes
                                            $rows = $get('changes') ?? [];
                                            foreach ($rows as $index => $row) {
                                                $date = $row['date'] ?? now()->format('Y-m-d');
                                                $amount = (float) ($row['amount'] ?? 0);
                                                $fromCurrencyId = (int) ($row['currency_id'] ?? Currency::UZS_ID);
                                                $set("changes.$index.amount_uzs", OrderForm::convertPrice($amount, $fromCurrencyId, Currency::UZS_ID, (string) $date));
                                            }
                                        }),
                                ])
                                ->columnSpanFull(),
                        ])->columns(2),
                ])->from('2xl')->columnSpanFull(),
            ])->columns(3);
    }

    // Общий билдер HTML для суммы/оплаты/сдачи/долга — вызывается из Placeholder::content()
    private static function buildSummaryHtml(Get $get): HtmlString
    {
        $orderCurrencyId = (int) ($get('currency_id'));
        $currencyName = Currency::find($orderCurrencyId)->name ?? '';
        $date = $get('date') ?? now()->format('Y-m-d');

        $items = $get('items') ?? [];
        $total = 0.0;
        foreach ($items as $item) {
            $amount = (float) ($item['amount'] ?? 0);
            $price = (float) ($item['price'] ?? 0);
            if ($amount > 0 && $price >= 0) {
                $total += $amount * $price;
            }
        }

        $payments = $get('payments') ?? [];
        $paid = 0.0;
        foreach ($payments as $payment) {
            $amount = (float) ($payment['amount'] ?? 0);
            if ($amount > 0) {
                $fromCurrencyId = (int) ($payment['currency_id'] ?? Currency::UZS_ID);
                $paymentDate = isset($payment['date'])
                    ? substr((string) $payment['date'], 0, 10)
                    : substr((string) $date, 0, 10);
                $paid += self::convertPrice($amount, $fromCurrencyId, $orderCurrencyId, $paymentDate);
            }
        }

        // Sums up changes (cash given back to customer)
        $changes = $get('changes') ?? [];
        $returned = 0.0;
        foreach ($changes as $change) {
            $amount = (float) ($change['amount'] ?? 0);
            if ($amount > 0) {
                $fromCurrencyId = (int) ($change['currency_id'] ?? Currency::UZS_ID);
                $changeDate = isset($change['date'])
                    ? substr((string) $change['date'], 0, 10)
                    : substr((string) $date, 0, 10);
                $returned += self::convertPrice($amount, $fromCurrencyId, $orderCurrencyId, $changeDate);
            }
        }

        $discount = (float) ($get('discount') ?? 0);
        $debt = $total - $paid + $returned - $discount;

        return new HtmlString(
            'Сумма: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.number_format($total, 0, thousands_separator: ' ').' '.$currencyName.
            '<br> Оплачено: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.number_format($paid, 0, thousands_separator: ' ').' '.$currencyName.
            '<br> Сдача: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.number_format($returned, 0, thousands_separator: ' ').' '.$currencyName.
            '<br> Сделана уступка: &nbsp;&nbsp;'.number_format($discount, 0, thousands_separator: ' ').' '.$currencyName.
            '<br> Долг: &nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;&nbsp;'.number_format($debt, 0, thousands_separator: ' ').' '.$currencyName
        );
    }

    /**
     * Important: only USD to UZS and UZS to USD conversion is supported
     */
    public static function convertPrice(float $price, int $fromCurrencyId, int $toCurrencyId, string $date): float
    {
        if ($fromCurrencyId === $toCurrencyId) {
            return (float) $price;
        }

        $date = substr($date, 0, 10);

        $rate = (float) (CurrencyRate::getRate($date, Currency::USD_ID) ?? 0);

        if ($rate <= 0) {
            return 0.0;
        }

        if ($fromCurrencyId === Currency::UZS_ID && $toCurrencyId === Currency::USD_ID) {
            return (float) ($price / $rate);
        }

        if ($fromCurrencyId === Currency::USD_ID && $toCurrencyId === Currency::UZS_ID) {
            return (float) ($price * $rate);
        }

        return (float) $price;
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

        $data['date'] = $year.'-'.str_pad($month, 2, '0', STR_PAD_LEFT).'-01';

        // Ensure discount is saved as 0 when empty
        if (! isset($data['discount']) || $data['discount'] === null || $data['discount'] === '' || ! is_numeric($data['discount'])) {
            $data['discount'] = 0;
        }

        return $data;
    }
}
