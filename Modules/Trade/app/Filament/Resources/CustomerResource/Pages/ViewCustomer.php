<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Pages;

use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;
use Filament\Schemas\Schema;
use Modules\Cash\Models\Currency;
use Modules\Trade\Actions\RecalculateCustomerPayments;
use Modules\Trade\Filament\Actions\AddCustomerPaymentAction;
use Modules\Trade\Filament\Actions\EditOpeningBalanceAction;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\CustomerResource\Schemas\CustomerInfoList;
use Modules\Trade\Filament\Resources\CustomerResource\Widgets\DebtLedgerTable;
use Modules\Trade\Models\DebtLedger;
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

            AddCustomerPaymentAction::make(),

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

    protected function getFooterWidgets(): array
    {
        return [
            DebtLedgerTable::make([
                'customerId' => $this->record->id,
            ]),
        ];
    }
}
