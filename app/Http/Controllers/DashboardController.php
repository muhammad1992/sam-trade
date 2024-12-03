<?php

namespace App\Http\Controllers;

class DashboardController extends Controller
{
    public function __invoke()
    {
        if (auth()->user()->hasRole('admin')) {
            return redirect('/admin');
        }

        return view('dashboard');
    }
}
