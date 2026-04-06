<?php

declare(strict_types=1);

namespace Modules\Repair\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Repair\Models\RepairUsedPart;
use Illuminate\Auth\Access\HandlesAuthorization;

class RepairUsedPartPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:RepairUsedPart');
    }

    public function view(AuthUser $authUser, RepairUsedPart $repairUsedPart): bool
    {
        return $authUser->can('View:RepairUsedPart');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:RepairUsedPart');
    }

    public function update(AuthUser $authUser, RepairUsedPart $repairUsedPart): bool
    {
        return $authUser->can('Update:RepairUsedPart');
    }

    public function delete(AuthUser $authUser, RepairUsedPart $repairUsedPart): bool
    {
        return $authUser->can('Delete:RepairUsedPart');
    }

    public function restore(AuthUser $authUser, RepairUsedPart $repairUsedPart): bool
    {
        return $authUser->can('Restore:RepairUsedPart');
    }

    public function forceDelete(AuthUser $authUser, RepairUsedPart $repairUsedPart): bool
    {
        return $authUser->can('ForceDelete:RepairUsedPart');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:RepairUsedPart');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:RepairUsedPart');
    }

    public function replicate(AuthUser $authUser, RepairUsedPart $repairUsedPart): bool
    {
        return $authUser->can('Replicate:RepairUsedPart');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:RepairUsedPart');
    }

}