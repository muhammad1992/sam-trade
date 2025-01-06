<?php

namespace Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages;

use Modules\Inventory\Filament\Resources\RepairUsedPartResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRepairUsedParts extends ListRecords
{
    protected static string $resource = RepairUsedPartResource::class;

    protected static ?string $title = 'Ремонт б/у запчастей';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
