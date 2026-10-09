<?php

namespace Modules\Trade\Filament\Resources\CreditorResource\Pages;

use Filament\Actions\ActionGroup;
use Filament\Resources\Pages\ListRecords;
use Modules\Trade\Filament\Actions\AddCustomerPaymentAction;
use Modules\Trade\Filament\Actions\EditOpeningBalanceAction;
use Modules\Trade\Filament\Resources\CreditorResource\CreditorResource;

class ListCreditors extends ListRecords
{
    protected static string $resource = CreditorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            AddCustomerPaymentAction::makeWithCustomerSelect(),

            ActionGroup::make([
                EditOpeningBalanceAction::make(),
            ])
                ->label('Действия')
                ->icon('heroicon-o-ellipsis-vertical')
                ->button(),
        ];
    }
}
