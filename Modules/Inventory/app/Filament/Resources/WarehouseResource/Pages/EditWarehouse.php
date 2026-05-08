<?php

namespace Modules\Inventory\Filament\Resources\WarehouseResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Inventory\Filament\Resources\WarehouseResource;

class EditWarehouse extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
