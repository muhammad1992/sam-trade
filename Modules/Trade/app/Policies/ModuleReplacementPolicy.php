<?php

declare(strict_types=1);

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\ModuleReplacement;

class ModuleReplacementPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ModuleReplacement');
    }

    public function view(AuthUser $authUser, ModuleReplacement $moduleReplacement): bool
    {
        return $authUser->can('View:ModuleReplacement');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ModuleReplacement');
    }

    public function update(AuthUser $authUser, ModuleReplacement $moduleReplacement): bool
    {
        return $authUser->can('Update:ModuleReplacement');
    }

    public function delete(AuthUser $authUser, ModuleReplacement $moduleReplacement): bool
    {
        return $authUser->can('Delete:ModuleReplacement');
    }

    public function restore(AuthUser $authUser, ModuleReplacement $moduleReplacement): bool
    {
        return $authUser->can('Restore:ModuleReplacement');
    }

    public function forceDelete(AuthUser $authUser, ModuleReplacement $moduleReplacement): bool
    {
        return $authUser->can('ForceDelete:ModuleReplacement');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ModuleReplacement');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ModuleReplacement');
    }

    public function replicate(AuthUser $authUser, ModuleReplacement $moduleReplacement): bool
    {
        return $authUser->can('Replicate:ModuleReplacement');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ModuleReplacement');
    }
}
