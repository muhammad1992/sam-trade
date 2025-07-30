<?php

namespace Modules\Repair\Filament\Resources\RoleResource\Pages;

use Filament\Actions\CreateAction;
use Modules\Repair\Filament\Resources\RoleResource;
use Filament\Actions;
use Filament\Resources\Pages\ListRecords;

class ListRoles extends ListRecords
{
    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [
            CreateAction::make()->createAnother(false),
        ];
    }
}
