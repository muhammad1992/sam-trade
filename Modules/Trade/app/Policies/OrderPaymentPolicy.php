<?php

declare(strict_types=1);

namespace Modules\Trade\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\OrderPayment;
use Illuminate\Auth\Access\HandlesAuthorization;

class OrderPaymentPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:OrderPayment');
    }

    public function view(AuthUser $authUser, OrderPayment $orderPayment): bool
    {
        return $authUser->can('View:OrderPayment');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:OrderPayment');
    }

    public function update(AuthUser $authUser, OrderPayment $orderPayment): bool
    {
        return $authUser->can('Update:OrderPayment');
    }

    public function delete(AuthUser $authUser, OrderPayment $orderPayment): bool
    {
        return $authUser->can('Delete:OrderPayment');
    }

    public function restore(AuthUser $authUser, OrderPayment $orderPayment): bool
    {
        return $authUser->can('Restore:OrderPayment');
    }

    public function forceDelete(AuthUser $authUser, OrderPayment $orderPayment): bool
    {
        return $authUser->can('ForceDelete:OrderPayment');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:OrderPayment');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:OrderPayment');
    }

    public function replicate(AuthUser $authUser, OrderPayment $orderPayment): bool
    {
        return $authUser->can('Replicate:OrderPayment');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:OrderPayment');
    }

}