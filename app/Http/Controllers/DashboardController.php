<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function __invoke()
    {
        if (auth()->user()->hasRole('admin')) {
            return redirect('/admin');
        }

        if (auth()->user()->hasRole('certifier') || auth()->user()->hasRole('repairman') ||
            auth()->user()->hasRole('operator') || auth()->user()->hasRole('contract-creator')) {
            return redirect('/repair');
        }

        if (auth()->user()->hasRole('seller')) {
            return redirect('/trade');
        }

        return view('dashboard');
    }
}
