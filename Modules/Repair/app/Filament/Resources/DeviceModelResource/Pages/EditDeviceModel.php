<?php

namespace Modules\Repair\Filament\Resources\DeviceModelResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\DeviceModelResource;

class EditDeviceModel extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = DeviceModelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
