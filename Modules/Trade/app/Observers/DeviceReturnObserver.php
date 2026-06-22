<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Services\DeviceReturnService;

class DeviceReturnObserver
{
    public function __construct(private readonly DeviceReturnService $service) {}

    /**
     * Hujjat o'chirilishidan oldin расходni bekor qilib, qurilma statuslarini
     * qayta hisoblaymiz (kassa qoldig'i ham tiklanadi).
     */
    public function deleting(DeviceReturn $return): void
    {
        $this->service->revertEffects($return);
    }

    /**
     * Hujjat tiklansa o'chirilgan расход qayta tiklanadi (yangisi yaratilmaydi).
     */
    public function restored(DeviceReturn $return): void
    {
        $this->service->restoreEffects($return);
    }
}
