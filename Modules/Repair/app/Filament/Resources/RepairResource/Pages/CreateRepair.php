<?php

namespace Modules\Repair\Filament\Resources\RepairResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\RepairResource;

class CreateRepair extends CreateRecord
{
    protected static string $resource = RepairResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
