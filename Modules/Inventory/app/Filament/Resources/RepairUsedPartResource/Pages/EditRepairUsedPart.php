<?php

namespace Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages;

use Modules\Inventory\Filament\Resources\RepairUsedPartResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRepairUsedPart extends EditRecord
{
    protected static string $resource = RepairUsedPartResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
