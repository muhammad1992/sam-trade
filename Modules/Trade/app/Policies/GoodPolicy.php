<?php

namespace Modules\Trade\Policies;

use App\Models\User;
use Modules\Trade\Models\Good;
use Illuminate\Auth\Access\HandlesAuthorization;

class GoodPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_good::resource::good');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Good $good): bool
    {
        return $user->can('view_good::resource::good');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_good::resource::good');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Good $good): bool
    {
        return $user->can('update_good::resource::good');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Good $good): bool
    {
        return $user->can('delete_good::resource::good');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_good::resource::good');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Good $good): bool
    {
        return $user->can('force_delete_good::resource::good');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_good::resource::good');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Good $good): bool
    {
        return $user->can('restore_good::resource::good');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_good::resource::good');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Good $good): bool
    {
        return $user->can('replicate_good::resource::good');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_good::resource::good');
    }
}
