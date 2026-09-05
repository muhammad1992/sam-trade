<?php

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\GoodCategory;

class GoodCategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:GoodCategory');
    }

    public function view(AuthUser $authUser, GoodCategory $goodCategory): bool
    {
        return $authUser->can('View:GoodCategory');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:GoodCategory');
    }

    public function update(AuthUser $authUser, GoodCategory $goodCategory): bool
    {
        return $authUser->can('Update:GoodCategory');
    }

    public function delete(AuthUser $authUser, GoodCategory $goodCategory): bool
    {
        return $authUser->can('Delete:GoodCategory');
    }

    public function restore(AuthUser $authUser, GoodCategory $goodCategory): bool
    {
        return $authUser->can('Restore:GoodCategory');
    }

    public function forceDelete(AuthUser $authUser, GoodCategory $goodCategory): bool
    {
        return $authUser->can('ForceDelete:GoodCategory');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:GoodCategory');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:GoodCategory');
    }

    public function replicate(AuthUser $authUser, GoodCategory $goodCategory): bool
    {
        return $authUser->can('Replicate:GoodCategory');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:GoodCategory');
    }
}
