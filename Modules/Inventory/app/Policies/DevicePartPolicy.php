<?php

namespace Modules\Inventory\Policies;

use App\Models\User;
use Modules\Inventory\Models\DevicePart;
use Illuminate\Auth\Access\HandlesAuthorization;

class DevicePartPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_remainder');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DevicePart $devicePart): bool
    {
        return $user->can('view_remainder');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_remainder');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DevicePart $devicePart): bool
    {
        return $user->can('update_remainder');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DevicePart $devicePart): bool
    {
        return $user->can('delete_remainder');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_remainder');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, DevicePart $devicePart): bool
    {
        return $user->can('force_delete_remainder');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_remainder');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, DevicePart $devicePart): bool
    {
        return $user->can('restore_remainder');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_remainder');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, DevicePart $devicePart): bool
    {
        return $user->can('replicate_remainder');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_remainder');
    }
}
