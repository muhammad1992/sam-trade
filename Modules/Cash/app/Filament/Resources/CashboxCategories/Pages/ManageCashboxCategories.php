<?php

namespace Modules\Cash\Filament\Resources\CashboxCategories\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Cash\Filament\Resources\CashboxCategories\CashboxCategoryResource;

class ManageCashboxCategories extends ManageRecords
{
    protected static string $resource = CashboxCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false),
        ];
    }
}
