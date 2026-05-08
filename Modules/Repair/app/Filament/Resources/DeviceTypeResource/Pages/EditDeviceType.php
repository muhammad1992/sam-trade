<?php

namespace Modules\Repair\Filament\Resources\DeviceTypeResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\DeviceTypeResource;

class EditDeviceType extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = DeviceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
