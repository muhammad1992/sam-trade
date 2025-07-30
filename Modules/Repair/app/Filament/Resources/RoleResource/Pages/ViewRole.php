<?php

namespace Modules\Repair\Filament\Resources\RoleResource\Pages;

use Filament\Actions\EditAction;
use Modules\Repair\Filament\Resources\RoleResource;
use Filament\Actions;
use Filament\Resources\Pages\ViewRecord;

class ViewRole extends ViewRecord
{
    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            EditAction::make(),
        ];
    }
}
