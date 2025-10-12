<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Schema;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Actions\RecalculateCustomerPayments;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\CustomerResource\Schemas\CustomerInfoList;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Services\DebtLedgerService;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    public $payment_amount = 0;
    public $payment_currency_id = null;
    public $payment_date = null;
    public $payment_description = '';

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),

            ActionGroup::make([

                Action::make('add_payment')
                    ->label('Добавить оплату')
                    ->icon('heroicon-o-banknotes')
                    ->color('primary')
                    ->modalHeading('Добавить оплату')
                    ->modalDescription('Введите сумму оплаты от клиента')
                    ->modalSubmitActionLabel('Сохранить')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                \Filament\Forms\Components\TextInput::make('amount')
                                    ->label('Сумма')
                                    ->numeric()
                                    ->required()
                                    ->placeholder('0.00'),
                                \Filament\Forms\Components\Select::make('currency_id')
                                    ->label('Валюта')
                                    ->required()
                                    ->options(Currency::all()->pluck('name', 'id'))
                                    ->default(Currency::UZS_ID),
                            ]),
                        Grid::make(2)
                            ->schema([
                                DatePicker::make('payment_date')
                                    ->label('Дата')
                                    ->required()
                                    ->default(now()),
                                \Filament\Forms\Components\Select::make('cashbox_id')
                                    ->label('Касса')
                                    ->required()
                                    ->options(Cashbox::all()->pluck('name', 'id'))
                                    ->searchable(),
                            ]),
                        \Filament\Forms\Components\Textarea::make('note')
                            ->label('Описание')
                            ->placeholder('')
                            ->rows(2),
                    ])
                    ->action(function (array $data) {
                        $this->addPayment($data);
                    }),


                Action::make('edit_opening_balance')
                    ->label('Редактировать начальный баланс')
                    ->icon('heroicon-o-pencil-square')
                    ->modalHeading('Редактировать начальный баланс')
                    ->modalDescription('Введите начальный баланс клиента')
                    ->modalSubmitActionLabel('Сохранить')
                    ->color('danger')
                    ->schema([
                        Grid::make(3)
                            ->schema([
                                TextEntry::make('spacer')
                                    ->label(new HtmlString('&nbsp;'))
                                    ->columnSpan(2),
                                DatePicker::make('opening_balance_date')
                                    ->label('Дата')
                                    ->required()
                                    ->default(fn() => app(DebtLedgerService::class)->getOpeningDate($this->record->id) ?? now()->format('Y-01-01'))
                                    ->columnSpan(1),
                            ]),

                        Fieldset::make('Долг')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        \Filament\Forms\Components\TextInput::make('debt_uzs')
                                            ->label('UZS')
                                            ->numeric()
                                            ->default(fn() => $this->openingBalances['uzs']['debit'])
                                            ->suffix('сум')
                                            ->placeholder('0.00'),
                                        \Filament\Forms\Components\TextInput::make('debt_usd')
                                            ->label('USD')
                                            ->numeric()
                                            ->default(fn() => $this->openingBalances['usd']['debit'])
                                            ->suffix('$')
                                            ->placeholder('0.00'),
                                    ])
                            ])->columns(1),
                        Fieldset::make('Аванс')
                            ->schema([
                                Grid::make(2)
                                    ->schema([
                                        \Filament\Forms\Components\TextInput::make('advance_uzs')
                                            ->label('UZS')
                                            ->numeric()
                                            ->default(fn() => $this->openingBalances['uzs']['credit'])
                                            ->suffix('сум')
                                            ->placeholder('0.00'),
                                        \Filament\Forms\Components\TextInput::make('advance_usd')
                                            ->label('USD')
                                            ->numeric()
                                            ->default(fn() => $this->openingBalances['usd']['credit'])
                                            ->suffix('$')
                                            ->placeholder('0.00'),
                                    ])
                            ])->columns(1),
                    ])
                    ->action(function (array $data) {
                        $this->saveOpeningBalances($data);
                    }),
                Action::make('recalculate_balance')
                    ->label('Пересчитать баланс')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Пересчитать баланс')
                    ->modalDescription('Вы уверены, что хотите пересчитать баланс клиента? Это пересчитает все балансы по всем валютам.')
                    ->modalSubmitActionLabel('Пересчитать')
                    ->action(function () {
                        $this->recalculateBalance();
                    }),
            ])
                ->label('Действия')
                ->icon('heroicon-o-ellipsis-vertical')
                ->button(),
        ];
    }

    public function recalculateBalance(): void
    {
        $recalculateCustomerPayments = app(RecalculateCustomerPayments::class);
        $recalculateCustomerPayments->handle($this->record->id);

        Notification::make()
            ->success()
            ->title('Готово!')
            ->body('Баланс клиента успешно пересчитан.')
            ->send();
    }

    public function addPayment(array $data): void
    {
        DB::transaction(function () use ($data) {
            // OrderPayment yaratish - observer avtomatik DebtLedger yaratadi
            OrderPayment::create([
                'customer_id' => $this->record->id,
                'order_id' => null, // Umumiy to'lov (orderga tegishli emas)
                'currency_id' => $data['currency_id'],
                'amount' => (float)$data['amount'],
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
    }

    public function infolist(Schema $schema): Schema
    {
        return CustomerInfoList::configure($schema);
    }

    public function saveOpeningBalances(array $data): void
    {
        DB::transaction(function () use ($data) {
            $debtLedgerService = app(DebtLedgerService::class);

            // Date'ni olish
            $date = $data['opening_balance_date'] ?? now()->format('Y-m-d');
            if ($date instanceof \Carbon\Carbon) {
                $date = $date->format('Y-m-d');
            }

            DebtLedger::where('customer_id', $this->record->id)
                ->where('is_opening_balance', true)
                ->delete();

            // UZS: debt musbat, advance manfiy saqlanadi
            $uzsAmount = 0;
            $debtUzs = $data['debt_uzs'] ?? 0;
            $advanceUzs = $data['advance_uzs'] ?? 0;

            if (!empty($debtUzs) && $debtUzs > 0) {
                $uzsAmount = (float)$debtUzs;
            } elseif (!empty($advanceUzs) && $advanceUzs > 0) {
                $uzsAmount = -(float)$advanceUzs;
            }

            if ($uzsAmount != 0) {
                $debtLedgerService->createOpeningBalance(
                    $this->record->id,
                    $uzsAmount,
                    Currency::UZS_ID,
                    $date,
                    'Начальный баланс'
                );
            }

            // USD: debt musbat, advance manfiy saqlanadi
            $usdAmount = 0;
            $debtUsd = $data['debt_usd'] ?? 0;
            $advanceUsd = $data['advance_usd'] ?? 0;

            if (!empty($debtUsd) && $debtUsd > 0) {
                $usdAmount = (float)$debtUsd;
            } elseif (!empty($advanceUsd) && $advanceUsd > 0) {
                $usdAmount = -(float)$advanceUsd;
            }

            if ($usdAmount != 0) {
                $debtLedgerService->createOpeningBalance(
                    $this->record->id,
                    $usdAmount,
                    Currency::USD_ID,
                    $date,
                    'Начальный баланс'
                );
            }
        });

        Notification::make()
            ->success()
            ->title('Сохранено!')
            ->body('Начальный баланс успешно сохранен.')
            ->send();
    }

    public function getOpeningBalancesProperty(): array
    {
        $uzsBalance = DebtLedger::where('customer_id', $this->record->id)
            ->where('currency_id', Currency::UZS_ID)
            ->where('is_opening_balance', true)
            ->first();

        $usdBalance = DebtLedger::where('customer_id', $this->record->id)
            ->where('currency_id', Currency::USD_ID)
            ->where('is_opening_balance', true)
            ->first();

        return [
            'uzs' => [
                'debit' => $uzsBalance && $uzsBalance->balance > 0 ? $uzsBalance->amount : 0,
                'credit' => $uzsBalance && $uzsBalance->balance < 0 ? abs($uzsBalance->amount) : 0,
            ],
            'usd' => [
                'debit' => $usdBalance && $usdBalance->balance > 0 ? $usdBalance->amount : 0,
                'credit' => $usdBalance && $usdBalance->balance < 0 ? abs($usdBalance->amount) : 0,
            ],
        ];
    }

    public function getCurrentBalancesProperty(): array
    {
        $debtLedgerService = app(DebtLedgerService::class);

        $uzsBalance = $debtLedgerService->getLatestBalanceByCurrency($this->record->id, Currency::UZS_ID);
        $usdBalance = $debtLedgerService->getLatestBalanceByCurrency($this->record->id, Currency::USD_ID);

        return [
            'uzs' => [
                'debit' => $uzsBalance > 0 ? $uzsBalance : 0,
                'credit' => $uzsBalance < 0 ? abs($uzsBalance) : 0,
            ],
            'usd' => [
                'debit' => $usdBalance > 0 ? $usdBalance : 0,
                'credit' => $usdBalance < 0 ? abs($usdBalance) : 0,
            ],
        ];
    }

    protected function getFooterWidgets(): array
    {
        return [
            \Modules\Trade\Filament\Resources\CustomerResource\Widgets\DebtLedgerTable::make([
                'customerId' => $this->record->id,
            ]),
        ];
    }
}
