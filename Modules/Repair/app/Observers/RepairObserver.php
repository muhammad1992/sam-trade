<?php

namespace Modules\Repair\Observers;

use Modules\Repair\Models\Repair;
use Modules\Repair\Models\RepairPayment;
use Modules\Repair\Models\RepairUsedPart;
use Modules\Repair\Models\RepairUsedService;

class RepairObserver
{

    /**
     * Handle the Repair "creating" event.
     */
    public function creating(Repair $repair): void
    {
        $user_id = auth()->id();
        if ($user_id)
            $repair->created_by = $user_id;
    }

    public function created(Repair $repair): void
    {
        $repair->calculatePayment();
    }

    /**
     * Handle the Repair "updating" event.
     */
    public function updating(Repair $repair): void
    {
        $user_id = auth()->id();
        if ($user_id)
            $repair->updated_by = $user_id;
    }

    public function updated(Repair $repair): void
    {
        if ($repair->wasChanged(['repaired_at', 'currency_rate'])) {
            $repair->calculatePayment();
        }
    }

    /**
     * Handle the Repair "deleting" event.
     */
    public function deleting(Repair $repair): void
    {
        $user_id = auth()->id();
        if ($user_id) {
            $repair->updateQuietly(['deleted_by' => $user_id]);
        }

        if ($repair->payments()->exists()) {
            $repair->payments()->each(function (RepairPayment $payment) {
                $payment->delete();
            });
        }

        if ($repair->usedParts()->exists()) {
            $repair->usedParts()->each(function (RepairUsedPart $usedPart) {
                $usedPart->delete();
            });
        }

        if ($repair->usedServices()->exists()) {
            $repair->usedServices()->each(function (RepairUsedService $usedService) {
                $usedService->delete();
            });
        }
    }

    /**
     * Handle the Repair "restoring" event.
     */
    public function restoring(Repair $repair): void
    {
        $user_id = auth()->id();
        if ($user_id)
            $repair->updated_by = $user_id;


        if ($repair->payments()->exists()) {
            $repair->payments()->each(function (RepairPayment $repairPayment) use ($repair) {
                if ($repair->deleted_at === $repairPayment->deleted_at) {
                    $repairPayment->restore();
                }
            });
        }

        if ($repair->usedParts()->exists()) {
            $repair->usedParts()->each(function (RepairUsedPart $usedPart) use ($repair) {
                if ($repair->deleted_at === $usedPart->deleted_at) {
                    $usedPart->restore();
                }
            });
        }

        if ($repair->usedServices()->exists()) {
            $repair->usedServices()->each(function (RepairUsedService $usedService) use ($repair) {
                if ($repair->deleted_at === $usedService->deleted_at) {
                    $usedService->restore();
                }
            });
        }
    }

    public function restored(Repair $repair): void
    {
        $repair->calculatePayment();
    }

    /**
     * Handle the Repair "forceDeleting" event.
     */
    public function forceDeleting(Repair $repair): void
    {
        if ($repair->payments()->withTrashed()->exists()) {
            $repair->payments()->withTrashed()->each(function (RepairPayment $payment) {
                $payment->forceDelete();
            });
        }

        if ($repair->usedParts()->withTrashed()->exists()) {
            $repair->usedParts()->withTrashed()->each(function (RepairUsedPart $repairUsedPart) {
                $repairUsedPart->forceDelete();
            });
        }

        if ($repair->usedServices()->withTrashed()->exists()) {
            $repair->usedServices()->withTrashed()->each(function (RepairUsedService $repairUsedService) {
                $repairUsedService->forceDelete();
            });
        }
    }

}
