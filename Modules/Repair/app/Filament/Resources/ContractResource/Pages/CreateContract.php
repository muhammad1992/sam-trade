<?php

namespace Modules\Repair\Filament\Resources\ContractResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ContractResource;

class CreateContract extends CreateRecord
{
    protected static string $resource = ContractResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
