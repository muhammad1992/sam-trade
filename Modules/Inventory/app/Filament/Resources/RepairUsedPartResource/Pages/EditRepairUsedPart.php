<?php

namespace Modules\Inventory\Filament\Resources\RepairUsedPartResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource;

class EditRepairUsedPart extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = RepairUsedPartResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
