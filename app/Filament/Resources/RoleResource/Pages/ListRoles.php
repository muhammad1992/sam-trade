<?php

declare(strict_types=1);

namespace App\Filament\Resources\RoleResource\Pages;

use App\Filament\Resources\RoleResource;
use BezhanSalleh\FilamentShield\Resources\Roles\Pages\ListRoles as ShieldListRoles;
use Filament\Actions\CreateAction;

class ListRoles extends ShieldListRoles
{
    protected static string $resource = RoleResource::class;

    protected function getActions(): array
    {
        return [];
    }
}
