<?php

namespace Modules\Trade\Filament\Actions;

use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Infolists\Components\TextEntry;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Fieldset;
use Filament\Schemas\Components\Grid;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\HtmlString;
use Modules\Cash\Models\Currency;
use Modules\Trade\Actions\RecalculateCustomerPayments;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Services\DebtLedgerService;

class EditOpeningBalanceAction
{

    public static function make(?Customer $customer = null): Action
    {
        $isCreate = $customer === null;

        return Action::make($isCreate ? 'create_opening_balance' : 'edit_opening_balance')
            ->label($isCreate ? 'Добавить начальный баланс' : 'Редактировать начальный баланс')
            ->icon($isCreate ? 'heroicon-o-plus' : 'heroicon-o-pencil-square')
            ->color('warning')
            ->modalHeading($isCreate ? 'Добавить начальный баланс' : 'Редактировать начальный баланс')
            ->modalDescription('Введите начальный баланс клиента')
            ->modalSubmitActionLabel('Сохранить')
            ->fillForm(function () use ($customer) {
                if (!$customer) {
                    return [
                        'opening_balance_date' => now()->format('Y-01-01'),
                    ];
                }

                $uzsBalance = DebtLedger::where('customer_id', $customer->id)
                    ->where('currency_id', Currency::UZS_ID)
                    ->where('is_opening_balance', true)
                    ->first();

                $usdBalance = DebtLedger::where('customer_id', $customer->id)
                    ->where('currency_id', Currency::USD_ID)
                    ->where('is_opening_balance', true)
                    ->first();

                $debtLedgerService = app(DebtLedgerService::class);

                return [
                    'opening_balance_date' => $debtLedgerService->getOpeningDate($customer->id) ?? now()->format('Y-01-01'),
                    'debt_uzs' => $uzsBalance && $uzsBalance->balance > 0 ? $uzsBalance->amount : 0,
                    'debt_usd' => $usdBalance && $usdBalance->balance > 0 ? $usdBalance->amount : 0,
                    'advance_uzs' => $uzsBalance && $uzsBalance->balance < 0 ? abs($uzsBalance->amount) : 0,
                    'advance_usd' => $usdBalance && $usdBalance->balance < 0 ? abs($usdBalance->amount) : 0,
                ];
            })
            ->schema([

                Grid::make(3)
                    ->schema([

                        Select::make('customer_id')
                            ->label('Клиент')
                            ->options(Customer::query()->orderBy('name')->pluck('name', 'id'))
                            ->searchable()
                            ->required()
                            ->visible($isCreate)
                            ->preload()
                            ->reactive()
                            ->afterStateUpdated(function ($state, callable $set) {
                                if (!$state) {
                                    return;
                                }

                                $selectedCustomer = Customer::find($state);
                                if (!$selectedCustomer) {
                                    return;
                                }

                                $uzsBalance = DebtLedger::where('customer_id', $selectedCustomer->id)
                                    ->where('currency_id', Currency::UZS_ID)
                                    ->where('is_opening_balance', true)
                                    ->first();

                                $usdBalance = DebtLedger::where('customer_id', $selectedCustomer->id)
                                    ->where('currency_id', Currency::USD_ID)
                                    ->where('is_opening_balance', true)
                                    ->first();

                                $debtLedgerService = app(DebtLedgerService::class);

                                $set('opening_balance_date', $debtLedgerService->getOpeningDate($selectedCustomer->id) ?? now()->format('Y-01-01'));
                                $set('debt_uzs', $uzsBalance && $uzsBalance->balance > 0 ? $uzsBalance->amount : 0);
                                $set('debt_usd', $usdBalance && $usdBalance->balance > 0 ? $usdBalance->amount : 0);
                                $set('advance_uzs', $uzsBalance && $uzsBalance->balance < 0 ? abs($uzsBalance->amount) : 0);
                                $set('advance_usd', $usdBalance && $usdBalance->balance < 0 ? abs($usdBalance->amount) : 0);
                            })
                            ->columnSpan(2),

                        TextEntry::make('spacer')
                            ->label(new HtmlString('&nbsp;'))
                            ->visible(!$isCreate)
                            ->columnSpan(2),

                        DatePicker::make('opening_balance_date')
                            ->label('Дата')
                            ->required()
                            ->columnSpan(1),
                    ]),

                Fieldset::make('Долг')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('debt_uzs')
                                    ->label('UZS')
                                    ->numeric()
                                    ->suffix('сум')
                                    ->debounce()
                                    ->hint(fn($state) => number_format($state, 0, '.', ' '))
                                    ->placeholder('0.00'),
                                TextInput::make('debt_usd')
                                    ->label('USD')
                                    ->numeric()
                                    ->suffix('$')
                                    ->debounce()
                                    ->hint(fn($state) => number_format($state, 0, '.', ' '))
                                    ->placeholder('0.00'),
                            ])
                    ])->columns(1),

                Fieldset::make('Предоплата')
                    ->schema([
                        Grid::make(2)
                            ->schema([
                                TextInput::make('advance_uzs')
                                    ->label('UZS')
                                    ->numeric()
                                    ->suffix('сум')
                                    ->debounce()
                                    ->hint(fn($state) => number_format($state, 0, '.', ' '))
                                    ->placeholder('0.00'),
                                TextInput::make('advance_usd')
                                    ->label('USD')
                                    ->numeric()
                                    ->suffix('$')
                                    ->debounce()
                                    ->hint(fn($state) => number_format($state, 0, '.', ' '))
                                    ->placeholder('0.00'),
                            ])
                    ])->columns(1),
            ])
            ->action(function (array $data) use ($customer, $isCreate) {
                if ($isCreate) {
                    // Create mode: get customer from form data
                    $customerId = $data['customer_id'] ?? null;
                    if (!$customerId) {
                        Notification::make()
                            ->danger()
                            ->title('Ошибка!')
                            ->body('Выберите клиента.')
                            ->send();
                        return;
                    }
                    $selectedCustomer = Customer::find($customerId);
                    if ($selectedCustomer) {
                        static::saveOpeningBalances($selectedCustomer, $data);
                    }
                } else {
                    // Edit mode: use provided customer
                    if ($customer) {
                        static::saveOpeningBalances($customer, $data);
                    }
                }
            });
    }

    public static function saveOpeningBalances(Customer $customer, array $data): void
    {
        cache()->set("customer_payments_recalculation_lock_for_opening_balance_.{$customer->id}", true);

        DB::transaction(function () use ($customer, $data) {
            $debtLedgerService = app(DebtLedgerService::class);
            $date = $data['opening_balance_date'] ?? now()->format('Y-m-d');
            if ($date instanceof \Carbon\Carbon) {
                $date = $date->format('Y-m-d');
            }

            // Delete existing opening balances
            DebtLedger::where('customer_id', $customer->id)
                ->where('is_opening_balance', true)
                ->delete();

            // Calculate UZS amount
            $uzsDebt = (float)($data['debt_uzs'] ?? 0);
            $uzsAdvance = (float)($data['advance_uzs'] ?? 0);
            $uzsAmount = $uzsDebt - $uzsAdvance;

            // Calculate USD amount
            $usdDebt = (float)($data['debt_usd'] ?? 0);
            $usdAdvance = (float)($data['advance_usd'] ?? 0);
            $usdAmount = $usdDebt - $usdAdvance;

            // Create UZS opening balance if not zero
            if ($uzsAmount != 0) {
                $debtLedgerService->createOpeningBalance(
                    $customer->id,
                    $uzsAmount,
                    Currency::UZS_ID,
                    $date,
                    'Начальный баланс'
                );
            }

            // Create USD opening balance if not zero
            if ($usdAmount != 0) {
                $debtLedgerService->createOpeningBalance(
                    $customer->id,
                    $usdAmount,
                    Currency::USD_ID,
                    $date,
                    'Начальный баланс'
                );
            }
        });

        cache()->set("customer_payments_recalculation_lock_for_opening_balance_.{$customer->id}", false);

        app(RecalculateCustomerPayments::class)->handle($customer->id);

        Notification::make()
            ->success()
            ->title('Сохранено!')
            ->body('Начальный баланс успешно сохранен.')
            ->send();
    }
}
