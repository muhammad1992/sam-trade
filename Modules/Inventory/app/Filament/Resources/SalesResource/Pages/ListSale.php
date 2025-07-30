<?php

namespace Modules\Inventory\Filament\Resources\SalesResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Inventory\Filament\Resources\SaleResource;

class ListSale extends ListRecords
{
    protected static string $resource = SaleResource::class;

    protected static ?string $title = "Продажи";

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
