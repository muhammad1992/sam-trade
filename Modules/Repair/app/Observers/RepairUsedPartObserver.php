<?php

namespace Modules\Repair\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Repair\Models\RepairUsedPart;

class RepairUsedPartObserver
{
    public function created(RepairUsedPart $repairUsedPart): void
    {
        CalculateWarehouseBalanceFromDate::run($repairUsedPart->repair->repaired_at->format('Y-m-d'));
    }

    public function updated(RepairUsedPart $repairUsedPart): void
    {
        CalculateWarehouseBalanceFromDate::run($repairUsedPart->repair->repaired_at->format('Y-m-d'));
    }

    public function deleted(RepairUsedPart $repairUsedPart): void
    {
        CalculateWarehouseBalanceFromDate::run($repairUsedPart->repair->repaired_at->format('Y-m-d'));
    }

    public function restored(RepairUsedPart $repairUsedPart): void
    {
        CalculateWarehouseBalanceFromDate::run($repairUsedPart->repair->repaired_at->format('Y-m-d'));
    }

    public function forceDeleted(RepairUsedPart $repairUsedPart): void
    {
        CalculateWarehouseBalanceFromDate::run($repairUsedPart->repair->repaired_at->format('Y-m-d'));
    }
}
