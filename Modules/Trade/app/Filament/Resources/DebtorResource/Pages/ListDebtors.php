<?php

namespace Modules\Trade\Filament\Resources\DebtorResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Trade\Filament\Actions\EditOpeningBalanceAction;
use Modules\Trade\Filament\Resources\DebtorResource\DebtorResource;

class ListDebtors extends ListRecords
{
    protected static string $resource = DebtorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditOpeningBalanceAction::make(),
        ];
    }
}
