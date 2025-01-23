<?php

namespace Modules\Cash\Filament\Resources\CashboxesResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Resources\Pages\ManageRecords;
use Modules\Cash\Filament\Resources\CashboxesResource;

class ManageCashboxes extends ManageRecords
{
    protected static string $resource = CashboxesResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false),
        ];
    }
}
