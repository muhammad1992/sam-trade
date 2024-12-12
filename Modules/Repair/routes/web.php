<?php

use Modules\Repair\Http\Controllers\ContractController;

Route::get('repair/contract/{contract}/print/{lang?}', [ContractController::class, 'print'])
    ->name('repair.contract.print');
