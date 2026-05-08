<?php

namespace Modules\Repair\Filament\Resources\DeviceTypeResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DeviceTypeResource;

class CreateDeviceType extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = DeviceTypeResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
