<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CurrencyInnerRate;
use Illuminate\Auth\Access\HandlesAuthorization;

class CurrencyInnerRatePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CurrencyInnerRate');
    }

    public function view(AuthUser $authUser, CurrencyInnerRate $currencyInnerRate): bool
    {
        return $authUser->can('View:CurrencyInnerRate');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CurrencyInnerRate');
    }

    public function update(AuthUser $authUser, CurrencyInnerRate $currencyInnerRate): bool
    {
        return $authUser->can('Update:CurrencyInnerRate');
    }

    public function delete(AuthUser $authUser, CurrencyInnerRate $currencyInnerRate): bool
    {
        return $authUser->can('Delete:CurrencyInnerRate');
    }

    public function restore(AuthUser $authUser, CurrencyInnerRate $currencyInnerRate): bool
    {
        return $authUser->can('Restore:CurrencyInnerRate');
    }

    public function forceDelete(AuthUser $authUser, CurrencyInnerRate $currencyInnerRate): bool
    {
        return $authUser->can('ForceDelete:CurrencyInnerRate');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CurrencyInnerRate');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CurrencyInnerRate');
    }

    public function replicate(AuthUser $authUser, CurrencyInnerRate $currencyInnerRate): bool
    {
        return $authUser->can('Replicate:CurrencyInnerRate');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CurrencyInnerRate');
    }

}