<?php

namespace Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditWarehouseBalance extends EditRecord
{
    protected static string $resource = WarehouseBalanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
