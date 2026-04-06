<?php

declare(strict_types=1);

namespace Modules\Cash\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Cash\Models\CashboxTransfer;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashboxTransferPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CashboxTransfer');
    }

    public function view(AuthUser $authUser, CashboxTransfer $cashboxTransfer): bool
    {
        return $authUser->can('View:CashboxTransfer');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CashboxTransfer');
    }

    public function update(AuthUser $authUser, CashboxTransfer $cashboxTransfer): bool
    {
        return $authUser->can('Update:CashboxTransfer');
    }

    public function delete(AuthUser $authUser, CashboxTransfer $cashboxTransfer): bool
    {
        return $authUser->can('Delete:CashboxTransfer');
    }

    public function restore(AuthUser $authUser, CashboxTransfer $cashboxTransfer): bool
    {
        return $authUser->can('Restore:CashboxTransfer');
    }

    public function forceDelete(AuthUser $authUser, CashboxTransfer $cashboxTransfer): bool
    {
        return $authUser->can('ForceDelete:CashboxTransfer');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CashboxTransfer');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CashboxTransfer');
    }

    public function replicate(AuthUser $authUser, CashboxTransfer $cashboxTransfer): bool
    {
        return $authUser->can('Replicate:CashboxTransfer');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CashboxTransfer');
    }

}