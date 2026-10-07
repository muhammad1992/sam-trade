<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;
use Modules\Trade\Actions\RecalculateCustomerPayments;
use Modules\Trade\Filament\Actions\EditOpeningBalanceAction;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\CustomerResource\Schemas\CustomerInfoList;
use Modules\Trade\Filament\Resources\CustomerResource\Widgets\DebtLedgerTable;
use Modules\Trade\Models\DebtLedger;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Services\DebtLedgerService;

class ViewCustomer extends ViewRecord
{
    protected static string $resource = CustomerResource::class;

    public function infolist(Schema $schema): Schema
    {
        return CustomerInfoList::configure($schema);
    }

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),

            Action::make('add_payment')
                ->label('Добавить оплату')
                ->icon('heroicon-o-banknotes')
                ->color('success')
                ->modalHeading('Добавить оплату')
                ->modalDescription('Введите сумму оплаты от клиента')
                ->modalSubmitActionLabel('Сохранить')
                ->schema([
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
                                ->options(Currency::all()->pluck('name', 'id'))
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
                ->action(function (array $data) {
                    $this->addPayment($data);
                }),

            ActionGroup::make([

                EditOpeningBalanceAction::make($this->record),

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

    public function recalculateBalance(): void
    {
        app(RecalculateCustomerPayments::class)->handle($this->record->id);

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
    }

    protected function getFooterWidgets(): array
    {
        return [
            DebtLedgerTable::make([
                'customerId' => $this->record->id,
            ]),
        ];
    }
}
