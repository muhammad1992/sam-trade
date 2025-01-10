<?php

namespace Modules\Repair\Filament\Resources\DeviceTypeResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DeviceTypeResource;

class CreateDeviceType extends CreateRecord
{
    protected static string $resource = DeviceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
