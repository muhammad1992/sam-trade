<?php

namespace Modules\Cash\Filament\Resources\ExpenseResource\Pages;

use App\Filament\Concerns\RedirectsToIndex;
use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\ExpenseResource;

class CreateExpense extends CreateRecord
{
    use RedirectsToIndex;

    protected static string $resource = ExpenseResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
