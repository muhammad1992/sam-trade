<?php

namespace Modules\Repair\Filament\Resources\ResultOptionResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\ResultOptionResource;

class EditResultOption extends EditRecord
{
    protected static string $resource = ResultOptionResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
