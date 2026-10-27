<?php

use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevicePackageImportReportController;
use App\Http\Controllers\OrderReceiptController;
use App\Http\Controllers\QzTrayController;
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

Route::get('dashboard', DashboardController::class)
    ->middleware(['auth', 'verified'])
    ->name('dashboard');

Route::view('profile', 'profile')
    ->middleware(['auth'])
    ->name('profile');

Route::get('/api/qz-tray/sign', [QzTrayController::class, 'signMessage']);

Route::get('/orders/{order}/receipt', [OrderReceiptController::class, 'show'])
    ->middleware(['auth'])
    ->name('orders.receipt');

Route::get('/device-imports/{importKey}/report', DevicePackageImportReportController::class)
    ->where('importKey', '[a-f0-9]{64}')
    ->middleware('auth')
    ->name('device-imports.report');

require __DIR__.'/auth.php';
