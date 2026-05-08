<?php

namespace Modules\Trade\Filament\Resources\DevicePackageResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Trade\Filament\Resources\DevicePackageResource\DevicePackageResource;

class EditDevicePackage extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = DevicePackageResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ViewAction::make(),
            DeleteAction::make(),
        ];
    }
}
