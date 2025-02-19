<?php

namespace Modules\Repair\Observers;

use Modules\Repair\Models\DevicePart;

class DevicePartObserver
{
    public function deleting(DevicePart $devicePart): void
    {
        if ($devicePart->types()->exists()) {
            $devicePart->types()->detach();
        }

        $devicePart->outFlows()->delete();
        $devicePart->receipts()->delete();
    }
}
