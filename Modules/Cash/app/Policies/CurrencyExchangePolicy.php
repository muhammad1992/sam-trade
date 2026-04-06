<?php

declare(strict_types=1);

namespace Modules\Cash\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Cash\Models\CurrencyExchange;
use Illuminate\Auth\Access\HandlesAuthorization;

class CurrencyExchangePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CurrencyExchange');
    }

    public function view(AuthUser $authUser, CurrencyExchange $currencyExchange): bool
    {
        return $authUser->can('View:CurrencyExchange');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CurrencyExchange');
    }

    public function update(AuthUser $authUser, CurrencyExchange $currencyExchange): bool
    {
        return $authUser->can('Update:CurrencyExchange');
    }

    public function delete(AuthUser $authUser, CurrencyExchange $currencyExchange): bool
    {
        return $authUser->can('Delete:CurrencyExchange');
    }

    public function restore(AuthUser $authUser, CurrencyExchange $currencyExchange): bool
    {
        return $authUser->can('Restore:CurrencyExchange');
    }

    public function forceDelete(AuthUser $authUser, CurrencyExchange $currencyExchange): bool
    {
        return $authUser->can('ForceDelete:CurrencyExchange');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CurrencyExchange');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CurrencyExchange');
    }

    public function replicate(AuthUser $authUser, CurrencyExchange $currencyExchange): bool
    {
        return $authUser->can('Replicate:CurrencyExchange');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CurrencyExchange');
    }

}