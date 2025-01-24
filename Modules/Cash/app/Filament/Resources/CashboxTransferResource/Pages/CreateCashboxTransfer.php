<?php

namespace Modules\Cash\Filament\Resources\CashboxTransferResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\CashboxTransferResource;

class CreateCashboxTransfer extends CreateRecord
{
    protected static string $resource = CashboxTransferResource::class;

    protected static bool $canCreateAnother = false;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
