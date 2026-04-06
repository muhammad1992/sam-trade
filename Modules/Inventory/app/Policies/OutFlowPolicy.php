<?php

declare(strict_types=1);

namespace Modules\Inventory\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Inventory\Models\OutFlow;
use Illuminate\Auth\Access\HandlesAuthorization;

class OutFlowPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OutFlow');
    }

    public function view(AuthUser $authUser, OutFlow $outFlow): bool
    {
        return $authUser->can('View:OutFlow');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OutFlow');
    }

    public function update(AuthUser $authUser, OutFlow $outFlow): bool
    {
        return $authUser->can('Update:OutFlow');
    }

    public function delete(AuthUser $authUser, OutFlow $outFlow): bool
    {
        return $authUser->can('Delete:OutFlow');
    }

    public function restore(AuthUser $authUser, OutFlow $outFlow): bool
    {
        return $authUser->can('Restore:OutFlow');
    }

    public function forceDelete(AuthUser $authUser, OutFlow $outFlow): bool
    {
        return $authUser->can('ForceDelete:OutFlow');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OutFlow');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OutFlow');
    }

    public function replicate(AuthUser $authUser, OutFlow $outFlow): bool
    {
        return $authUser->can('Replicate:OutFlow');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OutFlow');
    }

}