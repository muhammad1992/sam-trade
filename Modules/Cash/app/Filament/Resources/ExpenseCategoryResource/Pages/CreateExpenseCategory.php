<?php

namespace Modules\Cash\Filament\Resources\ExpenseCategoryResource\Pages;

use Filament\Resources\Pages\CreateRecord;
use Modules\Cash\Filament\Resources\ExpenseCategoryResource;

class CreateExpenseCategory extends CreateRecord
{
    protected static string $resource = ExpenseCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [

        ];
    }
}
