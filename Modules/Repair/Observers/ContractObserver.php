<?php

namespace Modules\Repair\Observers;

use Modules\Repair\Models\Contract;

class ContractObserver
{
    /**
     * Handle the Contract "deleting" event.
     */
    public function deleting(Contract $contract): void
    {
        if ($contract->repair->exists()) {
            $contract->repair->delete();
        }
    }

    /**
     * Handle the Contract "restoring" event.
     */
    public function restoring(Contract $contract): void
    {
        if ($contract->repair->exists()) {
            $contract->repair->restore();
        }
    }

    /**
     * Handle the Contract "forceDeleting" event.
     */
    public function forceDeleting(Contract $contract): void
    {
        $repair = $contract->repair;

        if ($repair->exists()) {

            if ($repair->payments()->withTrashed()->exists()) {
                $repair->payments()->withTrashed()->forceDelete();
            }

            if ($repair->usedParts()->withTrashed()->exists()) {
                $repair->usedParts()->withTrashed()->forceDelete();
            }

            if ($repair->usedServices()->withTrashed()->exists()) {
                $repair->usedServices()->withTrashed()->forceDelete();
            }

            $repair->forceDelete();
        }
    }
}
