<?php

namespace Modules\Cash\Filament\Resources\PrixodResource\Pages;

use Modules\Cash\Filament\Resources\PrixodResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListPrixods extends ListRecords
{
    protected static string $resource = PrixodResource::class;

    protected static ?string $title = 'Приход';

    protected function getHeaderActions(): array
    {
        return [
            Actions\CreateAction::make(),
        ];
    }
}
