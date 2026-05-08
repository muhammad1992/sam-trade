<?php

namespace Modules\Repair\Filament\Resources\ResultOptionResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\ResultOptionResource;

class CreateResultOption extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = ResultOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
