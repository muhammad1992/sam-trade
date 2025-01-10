<?php

namespace Modules\Repair\Filament\Resources\DevicePartResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DevicePartResource;

class CreateDevicePart extends CreateRecord
{
    protected static string $resource = DevicePartResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
