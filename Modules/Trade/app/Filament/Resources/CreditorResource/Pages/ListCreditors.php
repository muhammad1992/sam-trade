<?php

namespace Modules\Trade\Filament\Resources\CreditorResource\Pages;

use Filament\Resources\Pages\ListRecords;
use Modules\Trade\Filament\Actions\EditOpeningBalanceAction;
use Modules\Trade\Filament\Resources\CreditorResource\CreditorResource;

class ListCreditors extends ListRecords
{
    protected static string $resource = CreditorResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditOpeningBalanceAction::make(),
        ];
    }
}
