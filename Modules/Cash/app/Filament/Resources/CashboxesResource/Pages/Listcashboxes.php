<?php

namespace Modules\Cash\Filament\Resources\CashboxesResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Cash\Filament\Resources\CashboxesResource;

class Listcashboxes extends ListRecords
{
    protected static string $resource = CashboxesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
