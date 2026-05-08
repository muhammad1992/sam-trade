<?php

namespace Modules\Repair\Filament\Resources\RepairResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Actions\ForceDeleteAction;
use Filament\Actions\RestoreAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\RepairResource;

class EditRepair extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = RepairResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
            ForceDeleteAction::make(),
            RestoreAction::make(),
        ];
    }
}
