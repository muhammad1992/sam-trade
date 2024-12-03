<?php

namespace Modules\Repair\Filament\Resources\ContragentResource\Pages;

use Filament\Actions\DeleteAction;
use Filament\Resources\Pages\EditRecord;
use Modules\Repair\Filament\Resources\ContragentResource;

class EditContragent extends EditRecord
{
    protected static string $resource = ContragentResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
