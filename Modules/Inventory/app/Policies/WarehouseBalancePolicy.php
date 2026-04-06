<?php

declare(strict_types=1);

namespace Modules\Inventory\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Inventory\Models\WarehouseBalance;
use Illuminate\Auth\Access\HandlesAuthorization;

class WarehouseBalancePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WarehouseBalance');
    }

    public function view(AuthUser $authUser, WarehouseBalance $warehouseBalance): bool
    {
        return $authUser->can('View:WarehouseBalance');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WarehouseBalance');
    }

    public function update(AuthUser $authUser, WarehouseBalance $warehouseBalance): bool
    {
        return $authUser->can('Update:WarehouseBalance');
    }

    public function delete(AuthUser $authUser, WarehouseBalance $warehouseBalance): bool
    {
        return $authUser->can('Delete:WarehouseBalance');
    }

    public function restore(AuthUser $authUser, WarehouseBalance $warehouseBalance): bool
    {
        return $authUser->can('Restore:WarehouseBalance');
    }

    public function forceDelete(AuthUser $authUser, WarehouseBalance $warehouseBalance): bool
    {
        return $authUser->can('ForceDelete:WarehouseBalance');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WarehouseBalance');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WarehouseBalance');
    }

    public function replicate(AuthUser $authUser, WarehouseBalance $warehouseBalance): bool
    {
        return $authUser->can('Replicate:WarehouseBalance');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WarehouseBalance');
    }

}