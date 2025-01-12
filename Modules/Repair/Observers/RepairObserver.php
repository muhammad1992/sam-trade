<?php

namespace Modules\Repair\Observers;

use Modules\Repair\Models\Repair;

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

    /**
     * Handle the Repair "updating" event.
     */
    public function updating(Repair $repair): void
    {
        $user_id = auth()->id();
        if ($user_id)
            $repair->updated_by = $user_id;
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
    }

    /**
     * Handle the Repair "restoring" event.
     */
    public function restoring(Repair $repair): void
    {
        $user_id = auth()->id();
        if ($user_id)
            $repair->updated_by = $user_id;
    }

}
