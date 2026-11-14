<?php

use Illuminate\Database\Eloquent\Model;
use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Models\CashboxTransfer;
use Modules\Cash\Models\CurrencyExchange;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\Income;
use Modules\Cash\Observers\CashboxTransferObserver;
use Modules\Cash\Observers\CurrencyExchangeObserver;
use Modules\Cash\Observers\ExpenseObserver;
use Modules\Cash\Observers\IncomeObserver;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\WarehouseTransfer;
use Modules\Inventory\Observers\OutFlowObserver;
use Modules\Inventory\Observers\WarehouseTransferObserver;
use Modules\Repair\Models\RepairPayment;
use Modules\Repair\Observers\RepairPaymentObserver;

it('recalculates balances from the earlier of the old and new dates when a record is redated', function (string $model, string $observer, string $action, string $oldDate, string $newDate, string $expectedDate) {
    /** @var Model $record */
    $record = new $model;
    $record->setRawAttributes(['date' => $oldDate], sync: true);
    $record->date = $newDate;
    $action::shouldRun()->once()->with($expectedDate);

    app($observer)->updated($record);
})->with([
    'cashbox transfer' => [CashboxTransfer::class, CashboxTransferObserver::class, CalculateCashboxBalanceFromDate::class],
    'income' => [Income::class, IncomeObserver::class, CalculateCashboxBalanceFromDate::class],
    'expense' => [Expense::class, ExpenseObserver::class, CalculateCashboxBalanceFromDate::class],
    'currency exchange' => [CurrencyExchange::class, CurrencyExchangeObserver::class, CalculateCashboxBalanceFromDate::class],
    'repair payment' => [RepairPayment::class, RepairPaymentObserver::class, CalculateCashboxBalanceFromDate::class],
    'outflow' => [OutFlow::class, OutFlowObserver::class, CalculateWarehouseBalanceFromDate::class],
    'warehouse transfer' => [WarehouseTransfer::class, WarehouseTransferObserver::class, CalculateWarehouseBalanceFromDate::class],
])->with([
    'moved later' => ['2026-11-05', '2026-11-20', '2026-11-05'],
    'moved earlier' => ['2026-11-20', '2026-11-05', '2026-11-05'],
    'date unchanged' => ['2026-11-05', '2026-11-05', '2026-11-05'],
    'raw original with time' => ['2026-11-05 00:00:00', '2026-11-20', '2026-11-05'],
]);
