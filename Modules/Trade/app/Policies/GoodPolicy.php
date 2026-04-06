<?php

declare(strict_types=1);

namespace Modules\Trade\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\Good;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:Good');
    }

    public function view(AuthUser $authUser, Good $good): bool
    {
        return $authUser->can('View:Good');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:Good');
    }

    public function update(AuthUser $authUser, Good $good): bool
    {
        return $authUser->can('Update:Good');
    }

    public function delete(AuthUser $authUser, Good $good): bool
    {
        return $authUser->can('Delete:Good');
    }

    public function restore(AuthUser $authUser, Good $good): bool
    {
        return $authUser->can('Restore:Good');
    }

    public function forceDelete(AuthUser $authUser, Good $good): bool
    {
        return $authUser->can('ForceDelete:Good');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:Good');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:Good');
    }

    public function replicate(AuthUser $authUser, Good $good): bool
    {
        return $authUser->can('Replicate:Good');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:Good');
    }

}