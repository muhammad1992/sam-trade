<?php

namespace Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource;

class EditWarehouseBalance extends EditRecord
{
    use RedirectsToIndex;

    protected static string $resource = WarehouseBalanceResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
