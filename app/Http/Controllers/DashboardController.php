<?php

namespace App\Http\Controllers;

use App\Enums\RolesEnum;

class DashboardController extends Controller
{
    public function __invoke()
    {
        if (auth()->user()->hasRole(RolesEnum::ADMIN->value)) {
            return redirect('/trade');
        }

        if (auth()->user()->hasAnyRole(RolesEnum::DIRECTOR->value, RolesEnum::STOREKEEPER->value, RolesEnum::SELLER->value)) {
            return redirect('/trade');
        }

        return view('dashboard');
    }
}
