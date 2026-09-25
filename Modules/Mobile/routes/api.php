<?php

use Illuminate\Support\Facades\Route;
use Modules\Mobile\Http\Controllers\AuthController;
use Modules\Mobile\Http\Controllers\CatalogController;
use Modules\Mobile\Http\Controllers\ModuleReplacementController;
use Modules\Mobile\Http\Controllers\OrderController;
use Modules\Mobile\Http\Controllers\ReceiptController;
use Modules\Mobile\Http\Controllers\ReferenceController;
use Modules\Mobile\Http\Controllers\ScanController;
use Modules\Mobile\Http\Controllers\StockConfirmationController;
use Modules\Mobile\Http\Middleware\CaptureSaveRequest;
use Modules\Mobile\Http\Middleware\EnsureMobileAccess;

/*
 *--------------------------------------------------------------------------
 * Mobile API Routes — /api/mobile/v1/...
 *--------------------------------------------------------------------------
 * Faqat `storekeeper` va `director` rollari kira oladi (EnsureMobileAccess).
 */

Route::prefix('mobile/v1')->group(function () {
    Route::post('auth/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', EnsureMobileAccess::class])->group(function () {
        Route::post('auth/logout', [AuthController::class, 'logout']);
        Route::get('auth/me', [AuthController::class, 'me']);

        Route::get('warehouses', [ReferenceController::class, 'warehouses']);
        Route::get('catalog/packages', [CatalogController::class, 'packages']);
        Route::get('catalog/devices', [CatalogController::class, 'devices']);
        Route::get('goods', [ReferenceController::class, 'goods']);
        Route::get('customers', [ReferenceController::class, 'customers']);
        Route::post('customers', [ReferenceController::class, 'storeCustomer']);

        Route::post('scan', [ScanController::class, 'scan']);
        Route::post('scan/batch', [ScanController::class, 'batch']);
        Route::post('stock-confirmations', [StockConfirmationController::class, 'store']);
        Route::get('stock-confirmations', [StockConfirmationController::class, 'index']);
        Route::get('stock-confirmations/{stockConfirmation}', [StockConfirmationController::class, 'show']);
        Route::post('stock-confirmations/{stockConfirmation}/cancel', [StockConfirmationController::class, 'cancel']);
        Route::post('module-replacement/scan', [ModuleReplacementController::class, 'scan']);
        Route::post('module-replacement', [ModuleReplacementController::class, 'store']);

        Route::post('receipt', [ReceiptController::class, 'store'])->middleware(CaptureSaveRequest::class.':receipt');
        Route::post('order', [OrderController::class, 'store'])->middleware(CaptureSaveRequest::class.':order');
    });
});
