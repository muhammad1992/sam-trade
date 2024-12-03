<?php

namespace App\Http\Controllers;

use App\Enums\RolesEnum;

class DashboardController extends Controller
{
    public function __invoke()
    {
        if (auth()->user()->hasRole(RolesEnum::ADMIN->value)) {
            return redirect('/admin');
        }

        if (auth()->user()->hasAnyRole(RolesEnum::OPERATOR->value, RolesEnum::REPAIRMAN->value, RolesEnum::CERTIFIER->value)) {
            return redirect('/repair');
        }

        if (auth()->user()->hasRole(RolesEnum::SELLER->value)) {
            return redirect('/trade');
        }

        return view('dashboard');
    }
}
