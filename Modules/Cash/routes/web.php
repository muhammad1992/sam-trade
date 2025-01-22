<?php

use Illuminate\Support\Facades\Route;
use Modules\Cash\Http\Controllers\CashController;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider within a group which
| contains the "web" middleware group. Now create something great!
|
*/

//Route::group([], function () {
//    Route::resource('cash', CashController::class)->names('cash');
//});

Route::middleware(['auth',])->group(function () {
    Route::group(['prefix' => '/income'], function () {
        Route::post('/', [\Modules\Cash\Http\Controllers\IncomeController::class, 'store'])->name('income.store');
    });

    Route::group(['prefix' => '/expense'], function () {
        Route::post('/', [\Modules\Cash\Http\Controllers\ExpenseController::class, 'store'])->name('income.store');
    });
});
