<?php

namespace Modules\Repair\Filament\Resources\MustBeRemontResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\ContractResource;
use Modules\Repair\Filament\Resources\DoneRemontResource;
use Modules\Repair\Filament\Resources\MustBeRemontResource;

class ListMustBeRemont extends ListRecords
{
    protected static string $resource = MustBeRemontResource::class;

    protected function getHeaderActions(): array
    {
        return [];
    }
}
