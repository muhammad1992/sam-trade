<?php

namespace Modules\Cash\Policies;

use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;
use Modules\Cash\Models\CashboxCategory;

class CashboxCategoryPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CashboxCategory');
    }

    public function view(AuthUser $authUser, CashboxCategory $cashboxCategory): bool
    {
        return $authUser->can('View:CashboxCategory');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CashboxCategory');
    }

    public function update(AuthUser $authUser, CashboxCategory $cashboxCategory): bool
    {
        return $authUser->can('Update:CashboxCategory');
    }

    public function delete(AuthUser $authUser, CashboxCategory $cashboxCategory): bool
    {
        return $authUser->can('Delete:CashboxCategory');
    }
}
