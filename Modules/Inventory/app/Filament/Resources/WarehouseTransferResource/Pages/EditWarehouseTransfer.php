<?php

namespace Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource;

class EditWarehouseTransfer extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = WarehouseTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
