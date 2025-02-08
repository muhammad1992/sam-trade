<?php

namespace Modules\Repair\Filament\Resources\BeholdenResource\Pages;

use Modules\Repair\Filament\Resources\BeholdenResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListBeholdens extends ListRecords
{
    protected static string $resource = BeholdenResource::class;

    protected static ?string $title = 'Дебиторы';

    protected function getHeaderActions(): array
    {
        return [];
    }
}
