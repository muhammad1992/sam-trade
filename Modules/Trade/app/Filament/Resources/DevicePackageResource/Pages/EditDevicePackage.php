<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;

class EditDevicePackage extends EditRecord
{
    protected static string $resource = DevicePackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
