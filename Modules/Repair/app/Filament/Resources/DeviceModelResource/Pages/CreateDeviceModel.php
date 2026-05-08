<?php

namespace Modules\Repair\Filament\Resources\DeviceModelResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DeviceModelResource;

class CreateDeviceModel extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = DeviceModelResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
