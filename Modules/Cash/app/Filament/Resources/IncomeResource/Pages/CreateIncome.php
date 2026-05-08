<?php

namespace Modules\Cash\Filament\Resources\IncomeResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\IncomeResource;

class CreateIncome extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = IncomeResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
