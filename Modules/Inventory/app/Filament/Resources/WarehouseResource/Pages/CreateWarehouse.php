<?php

namespace Modules\Inventory\Filament\Resources\WarehouseResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Inventory\Filament\Resources\WarehouseResource;

class CreateWarehouse extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = WarehouseResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
