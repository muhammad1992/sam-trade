<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    $user = auth()->user();
    if ($user && $user->hasAnyRole(['admin'])) {
        return redirect('/admin');
    } else {
        return redirect('/dashboard');
    }
//    else if ($user && $user->role_id == User2::DEPARTMENT_ROLE) {
//        return redirect('department');
//    } else {
//        return redirect('/comparator');
//    }
});

Route::get('dashboard', \App\Http\Controllers\DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

require __DIR__ . '/auth.php';
