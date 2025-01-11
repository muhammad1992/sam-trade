<?php

namespace Modules\Repair\Filament\Resources\ResultOptionResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ResultOptionResource;

class CreateResultOption extends CreateRecord
{
    protected static string $resource = ResultOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
