<?php

namespace Modules\Repair\Filament\Resources\DevicePartResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\DevicePartResource;

class EditDevicePart extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = DevicePartResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
