<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Trade\Filament\Resources\DeviceReturnResource\DeviceReturnResource;

class ListDeviceReturns extends ListRecords
{
    protected static string $resource = DeviceReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()
                ->label('Новый возврат'),
        ];
    }
}
