<?php

declare(strict_types=1);

namespace Modules\Trade\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\DevicePackage;
use Illuminate\Auth\Access\HandlesAuthorization;

class DevicePackagePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DevicePackage');
    }

    public function view(AuthUser $authUser, DevicePackage $devicePackage): bool
    {
        return $authUser->can('View:DevicePackage');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DevicePackage');
    }

    public function update(AuthUser $authUser, DevicePackage $devicePackage): bool
    {
        return $authUser->can('Update:DevicePackage');
    }

    public function delete(AuthUser $authUser, DevicePackage $devicePackage): bool
    {
        return $authUser->can('Delete:DevicePackage');
    }

    public function restore(AuthUser $authUser, DevicePackage $devicePackage): bool
    {
        return $authUser->can('Restore:DevicePackage');
    }

    public function forceDelete(AuthUser $authUser, DevicePackage $devicePackage): bool
    {
        return $authUser->can('ForceDelete:DevicePackage');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DevicePackage');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DevicePackage');
    }

    public function replicate(AuthUser $authUser, DevicePackage $devicePackage): bool
    {
        return $authUser->can('Replicate:DevicePackage');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DevicePackage');
    }

}