<?php

namespace Modules\Inventory\Filament\Resources\RemainderResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Inventory\Filament\Resources\RemainderResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditRemainder extends EditRecord
{
    protected static string $resource = RemainderResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
