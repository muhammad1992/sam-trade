<?php

namespace Modules\Repair\Filament\Resources\ServiceResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ServiceResource;

class CreateService extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = ServiceResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
