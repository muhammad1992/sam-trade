<?php

namespace Modules\Repair\Filament\Resources\DeviceResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\DeviceResource;

class CreateDevice extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = DeviceResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
