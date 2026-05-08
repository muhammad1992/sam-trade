<?php

namespace Modules\Repair\Filament\Resources\RepairResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Repair\Filament\Resources\RepairResource;

class CreateRepair extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = RepairResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
