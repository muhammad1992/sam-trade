<?php

declare(strict_types=1);

namespace Modules\Trade\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\StockConfirmation;

class StockConfirmationPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:StockConfirmation');
    }

    public function view(AuthUser $authUser, StockConfirmation $stockConfirmation): bool
    {
        return $authUser->can('View:StockConfirmation');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:StockConfirmation');
    }

    public function update(AuthUser $authUser, StockConfirmation $stockConfirmation): bool
    {
        return $authUser->can('Update:StockConfirmation');
    }

    public function delete(AuthUser $authUser, StockConfirmation $stockConfirmation): bool
    {
        return $authUser->can('Delete:StockConfirmation');
    }

    public function restore(AuthUser $authUser, StockConfirmation $stockConfirmation): bool
    {
        return $authUser->can('Restore:StockConfirmation');
    }

    public function forceDelete(AuthUser $authUser, StockConfirmation $stockConfirmation): bool
    {
        return $authUser->can('ForceDelete:StockConfirmation');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:StockConfirmation');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:StockConfirmation');
    }

    public function replicate(AuthUser $authUser, StockConfirmation $stockConfirmation): bool
    {
        return $authUser->can('Replicate:StockConfirmation');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:StockConfirmation');
    }
}
