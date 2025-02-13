<?php

namespace Modules\Repair\Observers;

use Carbon\Carbon;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Repair\Models\RepairUsedPart;

class RepairUsedPartObserver
{
    public function created(RepairUsedPart $repairUsedPart): void
    {
        if ($repairUsedPart->repair->repaired_at)
            CalculateWarehouseBalanceFromDate::run(Carbon::parse($repairUsedPart->repair->repaired_at)->format('Y-m-d'));

        $repairUsedPart->repair->calculatePayment();
    }

    public function updated(RepairUsedPart $repairUsedPart): void
    {
        if ($repairUsedPart->repair->repaired_at)
            CalculateWarehouseBalanceFromDate::run(Carbon::parse($repairUsedPart->repair->repaired_at)->format('Y-m-d'));

        $repairUsedPart->repair->calculatePayment();
    }

    public function deleted(RepairUsedPart $repairUsedPart): void
    {
        if ($repairUsedPart->repair->repaired_at)
            CalculateWarehouseBalanceFromDate::run(Carbon::parse($repairUsedPart->repair->repaired_at)->format('Y-m-d'));

        $repairUsedPart->repair->calculatePayment();
    }

    public function restored(RepairUsedPart $repairUsedPart): void
    {
        if ($repairUsedPart->repair->repaired_at)
            CalculateWarehouseBalanceFromDate::run(Carbon::parse($repairUsedPart->repair->repaired_at)->format('Y-m-d'));

        $repairUsedPart->repair->calculatePayment();
    }

    public function forceDeleted(RepairUsedPart $repairUsedPart): void
    {
        if ($repairUsedPart->repair->repaired_at)
            CalculateWarehouseBalanceFromDate::run(Carbon::parse($repairUsedPart->repair->repaired_at)->format('Y-m-d'));

        $repairUsedPart->repair->calculatePayment();
    }
}
