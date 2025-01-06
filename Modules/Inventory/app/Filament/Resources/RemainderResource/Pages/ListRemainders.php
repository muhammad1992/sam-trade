<?php

namespace Modules\Inventory\Filament\Resources\RemainderResource\Pages;

use Modules\Inventory\Filament\Resources\RemainderResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRemainders extends ListRecords
{
    protected static string $resource = RemainderResource::class;

    protected static ?string $title = 'Остаток';

    protected function getHeaderActions(): array
    {
        return [
//            Actions\CreateAction::make(),
        ];
    }
}
