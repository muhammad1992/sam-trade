<?php

namespace Modules\Repair\Observers;

use Modules\Repair\Models\RepairUsedService;

class RepairUsedServiceObserver
{
    public function created(RepairUsedService $repairUsedService): void
    {
        $repairUsedService->repair->calculatePayment();
    }

    public function updated(RepairUsedService $repairUsedService): void
    {
        $repairUsedService->repair->calculatePayment();
    }

    public function deleted(RepairUsedService $repairUsedService): void
    {
        $repairUsedService->repair->calculatePayment();
    }

    public function restored(RepairUsedService $repairUsedService): void
    {
        $repairUsedService->repair->calculatePayment();
    }

    public function forceDeleted(RepairUsedService $repairUsedService): void
    {
        $repairUsedService->repair->calculatePayment();
    }
}
