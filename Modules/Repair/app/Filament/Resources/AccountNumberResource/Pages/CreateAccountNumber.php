<?php

namespace Modules\Repair\Filament\Resources\AccountNumberResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\AccountNumberResource;

class CreateAccountNumber extends CreateRecord
{
    protected static string $resource = AccountNumberResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
