<?php

namespace Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource;

class CreateWarehouseBalance extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = WarehouseBalanceResource::class;
}
