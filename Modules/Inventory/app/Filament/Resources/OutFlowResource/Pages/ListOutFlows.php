<?php

namespace Modules\Inventory\Filament\Resources\OutFlowResource\Pages;

use Modules\Inventory\Filament\Resources\OutFlowResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListOutFlows extends ListRecords
{
    protected static string $resource = OutFlowResource::class;

    protected static ?string $title = 'Расходы';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
