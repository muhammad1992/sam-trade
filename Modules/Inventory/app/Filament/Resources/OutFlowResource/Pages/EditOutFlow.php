<?php

namespace Modules\Inventory\Filament\Resources\OutFlowResource\Pages;

use Modules\Inventory\Filament\Resources\OutFlowResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditOutFlow extends EditRecord
{
    protected static string $resource = OutFlowResource::class;

    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make(),
        ];
    }
}
