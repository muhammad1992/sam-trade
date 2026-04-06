<?php

declare(strict_types=1);

namespace Modules\Trade\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Trade\Models\DebtLedger;
use Illuminate\Auth\Access\HandlesAuthorization;

class DebtLedgerPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:DebtLedger');
    }

    public function view(AuthUser $authUser, DebtLedger $debtLedger): bool
    {
        return $authUser->can('View:DebtLedger');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:DebtLedger');
    }

    public function update(AuthUser $authUser, DebtLedger $debtLedger): bool
    {
        return $authUser->can('Update:DebtLedger');
    }

    public function delete(AuthUser $authUser, DebtLedger $debtLedger): bool
    {
        return $authUser->can('Delete:DebtLedger');
    }

    public function restore(AuthUser $authUser, DebtLedger $debtLedger): bool
    {
        return $authUser->can('Restore:DebtLedger');
    }

    public function forceDelete(AuthUser $authUser, DebtLedger $debtLedger): bool
    {
        return $authUser->can('ForceDelete:DebtLedger');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:DebtLedger');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:DebtLedger');
    }

    public function replicate(AuthUser $authUser, DebtLedger $debtLedger): bool
    {
        return $authUser->can('Replicate:DebtLedger');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:DebtLedger');
    }

}