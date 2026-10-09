<?php

namespace Modules\Trade\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\OrderPayment;

class AddCustomerPaymentAction
{
    /**
     * Mijozdan sotuvga bog'lanmagan to'lov qabul qilish; mijoz action yozuvidan olinadi
     * (mijoz sahifasi, mijozlar jadvali qatori).
     */
    public static function make(): Action
    {
        return static::build(selectsCustomer: false)
            ->modalDescription(fn (Customer $record): string => "Введите сумму оплаты от клиента «{$record->name}»");
    }

    /**
     * Xuddi shu to'lov, lekin mijoz formada tanlanadi (yozuvsiz ro'yxat sahifalari sarlavhasi uchun).
     */
    public static function makeWithCustomerSelect(): Action
    {
        return static::build(selectsCustomer: true)
            ->modalDescription('Введите сумму оплаты от клиента');
    }

    protected static function build(bool $selectsCustomer): Action
    {
        return Action::make('add_payment')
            ->label('Добавить оплату')
            ->icon('heroicon-o-banknotes')
            ->color('success')
            ->modalHeading('Добавить оплату')
            ->modalSubmitActionLabel('Сохранить')
            ->schema([
                Select::make('customer_id')
                    ->label('Клиент')
                    ->options(fn (): array => Customer::query()->orderBy('name')->pluck('name', 'id')->all())
                    ->searchable()
                    ->required()
                    ->visible($selectsCustomer),
                Grid::make(2)
                    ->schema([
                        TextInput::make('amount')
                            ->label('Сумма')
                            ->numeric()
                            ->required()
                            ->placeholder('0.00'),
                        Select::make('currency_id')
                            ->label('Валюта')
                            ->required()
                            ->options(fn (): array => Currency::query()->pluck('name', 'id')->all())
                            ->default(Currency::UZS_ID),
                    ]),
                Grid::make(2)
                    ->schema([
                        Select::make('cashbox_category_id')
                            ->label('Категория кассы')
                            ->placeholder('Все категории')
                            ->options(fn (): array => CashboxCategory::query()->orderBy('name')->pluck('name', 'id')->all())
                            ->searchable()
                            ->live()
                            ->dehydrated(false)
                            ->afterStateUpdated(function (mixed $state, Get $get, Set $set): void {
                                if (filled($state) && filled($get('cashbox_id'))
                                    && ! Cashbox::query()->whereKey($get('cashbox_id'))->where('category_id', $state)->exists()) {
                                    $set('cashbox_id', null);
                                }
                            }),
                        Select::make('cashbox_id')
                            ->label('Касса')
                            ->required()
                            ->options(fn (Get $get): array => Cashbox::query()
                                ->when(filled($get('cashbox_category_id')), fn (Builder $query): Builder => $query->where('category_id', $get('cashbox_category_id')))
                                ->pluck('name', 'id')->all())
                            ->searchable(),
                    ]),

                Grid::make(2)
                    ->schema([
                        DatePicker::make('payment_date')
                            ->label('Дата')
                            ->required()
                            ->default(now()),
                        Textarea::make('note')
                            ->label('Описание')
                            ->placeholder('')
                            ->rows(2),
                    ]),
            ])
            ->action(function (array $data, ?Customer $record) use ($selectsCustomer): void {
                $customerId = $selectsCustomer ? (int) $data['customer_id'] : $record->id;

                DB::transaction(function () use ($data, $customerId): void {
                    // OrderPayment yaratish - observer avtomatik DebtLedger yaratadi
                    OrderPayment::create([
                        'customer_id' => $customerId,
                        'order_id' => null, // Umumiy to'lov (orderga tegishli emas)
                        'currency_id' => $data['currency_id'],
                        'amount' => (float) $data['amount'],
                        'date' => $data['payment_date'],
                        'cashbox_id' => $data['cashbox_id'],
                        'note' => $data['note'] ?? null,
                    ]);
                });

                Notification::make()
                    ->success()
                    ->title('Сохранено!')
                    ->body('Оплата успешно добавлена.')
                    ->send();
            });
    }
}
