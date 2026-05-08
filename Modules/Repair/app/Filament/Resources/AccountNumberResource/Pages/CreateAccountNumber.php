<?php

namespace Modules\Repair\Filament\Resources\AccountNumberResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\AccountNumberResource;

class CreateAccountNumber extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = AccountNumberResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
