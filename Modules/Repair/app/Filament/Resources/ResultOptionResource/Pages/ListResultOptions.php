<?php

namespace Modules\Repair\Filament\Resources\ResultOptionResource\Pages;

use Filament\Actions\CreateAction;
use Filament\Resources\Pages\ListRecords;
use Modules\Repair\Filament\Resources\ResultOptionResource;

class ListResultOptions extends ListRecords
{
    protected static string $resource = ResultOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            CreateAction::make(),
        ];
    }
}
