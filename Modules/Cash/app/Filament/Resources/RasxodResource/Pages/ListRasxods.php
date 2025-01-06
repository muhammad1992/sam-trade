<?php

namespace Modules\Cash\Filament\Resources\RasxodResource\Pages;

use Modules\Cash\Filament\Resources\RasxodResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRasxods extends ListRecords
{
    protected static string $resource = RasxodResource::class;

    protected static ?string $title = 'Расход';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
