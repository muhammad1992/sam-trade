<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Services\DeviceReturnService;

class DeviceReturnObserver
{
    public function __construct(private readonly DeviceReturnService $service) {}

    /**
     * Hujjat o'chirilishidan oldin to'lovlarni soft-delete qilamiz
     * (har biri DeviceReturnPaymentObserver orqali kassani qaytaradi) va
     * qurilma statuslarini qayta hisoblaymiz.
     */
    public function deleting(DeviceReturn $return): void
    {
        $return->payments()->each(function ($payment): void {
            $payment->delete();
        });

        $this->service->revertDeviceStatuses($return);
    }

    /**
     * Hujjat tiklansa to'lovlar ham tiklanadi va qurilma statuslari
     * qayta qo'llanadi.
     */
    public function restored(DeviceReturn $return): void
    {
        $return->payments()->onlyTrashed()->each(function ($payment): void {
            $payment->restore();
        });

        $this->service->applyDeviceStatuses($return);
    }
}
