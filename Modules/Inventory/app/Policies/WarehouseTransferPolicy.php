<?php

declare(strict_types=1);

namespace Modules\Inventory\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Inventory\Models\WarehouseTransfer;
use Illuminate\Auth\Access\HandlesAuthorization;

class WarehouseTransferPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:WarehouseTransfer');
    }

    public function view(AuthUser $authUser, WarehouseTransfer $warehouseTransfer): bool
    {
        return $authUser->can('View:WarehouseTransfer');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:WarehouseTransfer');
    }

    public function update(AuthUser $authUser, WarehouseTransfer $warehouseTransfer): bool
    {
        return $authUser->can('Update:WarehouseTransfer');
    }

    public function delete(AuthUser $authUser, WarehouseTransfer $warehouseTransfer): bool
    {
        return $authUser->can('Delete:WarehouseTransfer');
    }

    public function restore(AuthUser $authUser, WarehouseTransfer $warehouseTransfer): bool
    {
        return $authUser->can('Restore:WarehouseTransfer');
    }

    public function forceDelete(AuthUser $authUser, WarehouseTransfer $warehouseTransfer): bool
    {
        return $authUser->can('ForceDelete:WarehouseTransfer');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:WarehouseTransfer');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:WarehouseTransfer');
    }

    public function replicate(AuthUser $authUser, WarehouseTransfer $warehouseTransfer): bool
    {
        return $authUser->can('Replicate:WarehouseTransfer');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:WarehouseTransfer');
    }

}