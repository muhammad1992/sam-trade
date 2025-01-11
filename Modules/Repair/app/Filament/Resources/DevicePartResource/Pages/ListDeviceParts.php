<?php

namespace Modules\Repair\Filament\Resources\DevicePartResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\DevicePartResource;

class ListDeviceParts extends ListRecords
{
    protected static string $resource = DevicePartResource::class;

    protected static ?string $title = 'Запчасти';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false),
        ];
    }
}
