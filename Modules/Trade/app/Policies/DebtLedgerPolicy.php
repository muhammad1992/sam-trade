<?php

namespace Modules\Trade\Policies;

use App\Models\User;
use Modules\Trade\Models\DebtLedger;
use Illuminate\Auth\Access\HandlesAuthorization;

class DebtLedgerPolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, DebtLedger $debtLedger): bool
    {
        return $user->can('view_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, DebtLedger $debtLedger): bool
    {
        return $user->can('update_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, DebtLedger $debtLedger): bool
    {
        return $user->can('delete_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, DebtLedger $debtLedger): bool
    {
        return $user->can('force_delete_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, DebtLedger $debtLedger): bool
    {
        return $user->can('restore_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, DebtLedger $debtLedger): bool
    {
        return $user->can('replicate_debtor::resource::debtor');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_debtor::resource::debtor');
    }
}
