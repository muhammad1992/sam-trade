<?php

namespace Modules\Repair\Filament\Resources\DefectOptionsResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\DefectOptionsResource;

class EditDefectOptions extends EditRecord
{
    protected static string $resource = DefectOptionsResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
