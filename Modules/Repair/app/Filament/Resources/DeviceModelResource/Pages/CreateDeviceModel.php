<?php

namespace Modules\Repair\Filament\Resources\DeviceModelResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DeviceModelResource;

class CreateDeviceModel extends CreateRecord
{
    protected static string $resource = DeviceModelResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
