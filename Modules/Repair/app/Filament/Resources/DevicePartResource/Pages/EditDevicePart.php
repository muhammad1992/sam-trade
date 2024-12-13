<?php

namespace Modules\Repair\Filament\Resources\DevicePartResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\DevicePartResource;

class EditDevicePart extends EditRecord
{
    protected static string $resource = DevicePartResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
