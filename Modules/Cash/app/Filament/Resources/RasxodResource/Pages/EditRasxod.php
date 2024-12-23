<?php

namespace Modules\Cash\Filament\Resources\RasxodResource\Pages;

use Modules\Cash\Filament\Resources\RasxodResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRasxod extends EditRecord
{
    protected static string $resource = RasxodResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
