<?php

namespace Modules\Repair\Filament\Resources\DefectOptionsResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DefectOptionsResource;

class CreateDefectOptions extends CreateRecord
{
    protected static string $resource = DefectOptionsResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
