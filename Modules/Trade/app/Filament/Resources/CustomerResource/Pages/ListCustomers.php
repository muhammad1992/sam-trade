<?php

namespace Modules\Trade\Filament\Resources\CustomerResource\Pages;

use Filament\Actions\CreateAction;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListCustomers extends ListRecords
{
    protected static string $resource = CustomerResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
