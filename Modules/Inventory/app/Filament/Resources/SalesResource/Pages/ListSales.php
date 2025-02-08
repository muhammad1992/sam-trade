<?php

namespace Modules\Inventory\Filament\Resources\SalesResource\Pages;

use Filament\Actions;
use Filament\Resources\Pages\ListRecords;
use Modules\Inventory\Filament\Resources\SalesResource;

class ListSales extends ListRecords
{
    protected static string $resource = SalesResource::class;

    protected static ?string $title = "Продажи";

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
