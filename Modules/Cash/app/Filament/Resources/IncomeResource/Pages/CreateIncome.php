<?php

namespace Modules\Cash\Filament\Resources\IncomeResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\IncomeResource;

class CreateIncome extends CreateRecord
{
    protected static string $resource = IncomeResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
