<?php

namespace Modules\Repair\Filament\Resources\BeholdenResource\Pages;

use Filament\Actions\DeleteAction;
use Modules\Repair\Filament\Resources\BeholdenResource;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;

class EditBeholden extends EditRecord
{
    protected static string $resource = BeholdenResource::class;

    protected function getHeaderActions(): array
    {
        return [
            DeleteAction::make(),
        ];
    }
}
