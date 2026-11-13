<?php

declare(strict_types=1);

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\DeviceReturn;

class DeviceReturnPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DeviceReturn');
    }

    public function view(AuthUser $authUser, DeviceReturn $deviceReturn): bool
    {
        return $authUser->can('View:DeviceReturn');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DeviceReturn');
    }

    public function update(AuthUser $authUser, DeviceReturn $deviceReturn): bool
    {
        return $authUser->can('Update:DeviceReturn');
    }

    public function delete(AuthUser $authUser, DeviceReturn $deviceReturn): bool
    {
        return $authUser->can('Delete:DeviceReturn');
    }

    public function restore(AuthUser $authUser, DeviceReturn $deviceReturn): bool
    {
        return $authUser->can('Restore:DeviceReturn');
    }

    public function forceDelete(AuthUser $authUser, DeviceReturn $deviceReturn): bool
    {
        return $authUser->can('ForceDelete:DeviceReturn');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DeviceReturn');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DeviceReturn');
    }

    public function replicate(AuthUser $authUser, DeviceReturn $deviceReturn): bool
    {
        return $authUser->can('Replicate:DeviceReturn');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DeviceReturn');
    }
}
