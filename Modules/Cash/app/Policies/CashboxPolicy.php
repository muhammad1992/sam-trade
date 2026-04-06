<?php

declare(strict_types=1);

namespace Modules\Cash\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Cash\Models\Cashbox;
use Illuminate\Auth\Access\HandlesAuthorization;

class CashboxPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Cashbox');
    }

    public function view(AuthUser $authUser, Cashbox $cashbox): bool
    {
        return $authUser->can('View:Cashbox');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Cashbox');
    }

    public function update(AuthUser $authUser, Cashbox $cashbox): bool
    {
        return $authUser->can('Update:Cashbox');
    }

    public function delete(AuthUser $authUser, Cashbox $cashbox): bool
    {
        return $authUser->can('Delete:Cashbox');
    }

    public function restore(AuthUser $authUser, Cashbox $cashbox): bool
    {
        return $authUser->can('Restore:Cashbox');
    }

    public function forceDelete(AuthUser $authUser, Cashbox $cashbox): bool
    {
        return $authUser->can('ForceDelete:Cashbox');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Cashbox');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Cashbox');
    }

    public function replicate(AuthUser $authUser, Cashbox $cashbox): bool
    {
        return $authUser->can('Replicate:Cashbox');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Cashbox');
    }

}