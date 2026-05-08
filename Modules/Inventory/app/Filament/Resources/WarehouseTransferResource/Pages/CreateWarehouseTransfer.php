<?php

namespace Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource;

class CreateWarehouseTransfer extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = WarehouseTransferResource::class;
}
