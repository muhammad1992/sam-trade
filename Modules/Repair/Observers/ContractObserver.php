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
//        dump('deleting');
        if ($contract->repair->exists()){

//            dump('exists');
            $contract->repair->delete();
        }
    }

    /**
     * Handle the Contract "restoring" event.
     */
    public function restoring(Contract $contract): void
    {
        if ($contract->repair->exists())
            $contract->repair->restore();
    }
}
