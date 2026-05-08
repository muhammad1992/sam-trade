<?php

namespace Modules\Repair\Filament\Resources\DevicePartResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DevicePartResource;

class CreateDevicePart extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = DevicePartResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
