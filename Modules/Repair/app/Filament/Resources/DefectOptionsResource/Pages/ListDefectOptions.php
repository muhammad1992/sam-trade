<?php

namespace Modules\Repair\Filament\Resources\DefectOptionsResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\DefectOptionsResource;

class ListDefectOptions extends ListRecords
{
    protected static string $resource = DefectOptionsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
