<?php

namespace Modules\Cash\Filament\Resources\CashboxesResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\CashboxesResource;

class Createcashboxes extends CreateRecord
{
    protected static string $resource = CashboxesResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
