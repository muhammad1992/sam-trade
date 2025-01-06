<?php

use Modules\Repair\Http\Controllers\ContractController;

Route::get('repair/contract/receipt/{contract}', [ContractController::class, 'receipt'])
    ->name('repair.contract.receipt');

Route::get('repair/contract/{contract}/print/{lang?}', [ContractController::class, 'print'])
    ->name('repair.contract.print');
