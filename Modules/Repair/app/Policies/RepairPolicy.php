<?php

namespace Modules\Repair\Policies;

use App\Models\User;
use Modules\Repair\Models\Repair;
use Illuminate\Auth\Access\HandlesAuthorization;

class RepairPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_must::be::remont');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, Repair $repair): bool
    {
        return $user->can('view_must::be::remont');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_must::be::remont');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, Repair $repair): bool
    {
        return $user->can('update_must::be::remont');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, Repair $repair): bool
    {
        return $user->can('delete_must::be::remont');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_must::be::remont');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, Repair $repair): bool
    {
        return $user->can('force_delete_must::be::remont');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_must::be::remont');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, Repair $repair): bool
    {
        return $user->can('restore_must::be::remont');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_must::be::remont');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, Repair $repair): bool
    {
        return $user->can('replicate_must::be::remont');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_must::be::remont');
    }
}
