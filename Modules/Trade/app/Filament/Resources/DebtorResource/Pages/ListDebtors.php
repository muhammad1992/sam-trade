<?php

namespace Modules\Trade\Filament\Resources\DebtorResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Trade\Filament\Resources\DebtorResource\DebtorResource;

class ListDebtors extends ListRecords
{
    protected static string $resource = DebtorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            // No create action needed for debtors as they are existing orders
        ];
    }
}
