<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Pages\ViewRecord;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;

class ViewDevicePackage extends ViewRecord
{
    protected static string $resource = DevicePackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            EditAction::make(),
            DeleteAction::make(),
        ];
    }
}
