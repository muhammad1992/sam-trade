<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;

class CreateDevicePackage extends CreateRecord
{
    protected static string $resource = DevicePackageResource::class;

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('view', ['record' => $this->getRecord()]);
    }
}
