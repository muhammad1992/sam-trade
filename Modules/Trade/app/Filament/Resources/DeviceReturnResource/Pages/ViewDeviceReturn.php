<?php

namespace Modules\Trade\Filament\Resources\DeviceReturnResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Trade\Filament\Resources\DeviceReturnResource\DeviceReturnResource;

class ViewDeviceReturn extends ViewRecord
{
    protected static string $resource = DeviceReturnResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
