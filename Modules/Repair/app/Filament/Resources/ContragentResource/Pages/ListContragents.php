<?php

namespace Modules\Repair\Filament\Resources\ContragentResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\ContragentResource;

class ListContragents extends ListRecords
{
    protected static string $resource = ContragentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make()->createAnother(false),
        ];
    }
}
