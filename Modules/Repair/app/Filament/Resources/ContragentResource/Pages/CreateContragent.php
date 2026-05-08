<?php

namespace Modules\Repair\Filament\Resources\ContragentResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ContragentResource;

class CreateContragent extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = ContragentResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }

    protected static bool $canCreateAnother = false;
}
