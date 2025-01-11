<?php

namespace Modules\Repair\Filament\Resources\AccountNumberResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\AccountNumberResource;

class ListAccountNumbers extends ListRecords
{
    protected static string $resource = AccountNumberResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false),
        ];
    }
}
