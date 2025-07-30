<?php

namespace Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWarehouseTransfer extends EditRecord
{
    protected static string $resource = WarehouseTransferResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
