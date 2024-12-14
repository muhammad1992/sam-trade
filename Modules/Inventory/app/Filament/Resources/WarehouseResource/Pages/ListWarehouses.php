<?php

namespace Modules\Inventory\Filament\Resources\WarehouseResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Inventory\Filament\Resources\WarehouseResource;

class ListWarehouses extends ListRecords
{
    protected static string $resource = WarehouseResource::class;

    protected static ?string $title = 'Склады';

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
