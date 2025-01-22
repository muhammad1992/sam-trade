<?php

namespace Modules\Cash\Policies;

use App\Models\User;
use Modules\Cash\Models\CurrencyExchange;
use Illuminate\Auth\Access\HandlesAuthorization;

class CurrencyExchangePolicy
{
    use HandlesAuthorization;

    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->can('view_any_currency::exchange');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, CurrencyExchange $currencyExchange): bool
    {
        return $user->can('view_currency::exchange');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->can('create_currency::exchange');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, CurrencyExchange $currencyExchange): bool
    {
        return $user->can('update_currency::exchange');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, CurrencyExchange $currencyExchange): bool
    {
        return $user->can('delete_currency::exchange');
    }

    /**
     * Determine whether the user can bulk delete.
     */
    public function deleteAny(User $user): bool
    {
        return $user->can('delete_any_currency::exchange');
    }

    /**
     * Determine whether the user can permanently delete.
     */
    public function forceDelete(User $user, CurrencyExchange $currencyExchange): bool
    {
        return $user->can('force_delete_currency::exchange');
    }

    /**
     * Determine whether the user can permanently bulk delete.
     */
    public function forceDeleteAny(User $user): bool
    {
        return $user->can('force_delete_any_currency::exchange');
    }

    /**
     * Determine whether the user can restore.
     */
    public function restore(User $user, CurrencyExchange $currencyExchange): bool
    {
        return $user->can('restore_currency::exchange');
    }

    /**
     * Determine whether the user can bulk restore.
     */
    public function restoreAny(User $user): bool
    {
        return $user->can('restore_any_currency::exchange');
    }

    /**
     * Determine whether the user can replicate.
     */
    public function replicate(User $user, CurrencyExchange $currencyExchange): bool
    {
        return $user->can('replicate_currency::exchange');
    }

    /**
     * Determine whether the user can reorder.
     */
    public function reorder(User $user): bool
    {
        return $user->can('reorder_currency::exchange');
    }
}
