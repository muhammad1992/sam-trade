<?php

namespace Modules\Repair\Filament\Resources\DeviceCategoryResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DeviceCategoryResource;

class CreateDeviceCategory extends CreateRecord
{
    protected static string $resource = DeviceCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
