<?php

namespace Modules\Repair\Filament\Resources\ContragentResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ContragentResource;

class CreateContragent extends CreateRecord
{
    protected static string $resource = ContragentResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
