<?php

namespace Modules\Trade\Filament\Resources\GoodCategories\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ManageRecords;
use Modules\Trade\Filament\Resources\GoodCategories\GoodCategoryResource;

class ManageGoodCategories extends ManageRecords
{
    protected static string $resource = GoodCategoryResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
