<?php

namespace Modules\Trade\Observers;

use Illuminate\Support\Carbon;
use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Trade\Models\DeviceReturnPayment;

/**
 * Возврат to'lovi har o'zgarganda kassa qoldig'ini qayta hisoblaymiz
 * (OrderPaymentObserver kabi — to'lov to'g'ridan-to'g'ri kassa manbai).
 */
class DeviceReturnPaymentObserver
{
    public function created(DeviceReturnPayment $payment): void
    {
        $this->recalculate($payment);
    }

    public function updated(DeviceReturnPayment $payment): void
    {
        $this->recalculate($payment);

        // Sana o'zgargan bo'lsa, eski sanadan boshlab ham qayta hisoblaymiz.
        if ($payment->wasChanged('date')) {
            $original = $payment->getOriginal('date');
            if ($original !== null) {
                CalculateCashboxBalanceFromDate::run(Carbon::parse($original)->format('Y-m-d'));
            }
        }
    }

    public function deleted(DeviceReturnPayment $payment): void
    {
        $this->recalculate($payment);
    }

    public function restored(DeviceReturnPayment $payment): void
    {
        $this->recalculate($payment);
    }

    public function forceDeleted(DeviceReturnPayment $payment): void
    {
        $this->recalculate($payment);
    }

    private function recalculate(DeviceReturnPayment $payment): void
    {
        CalculateCashboxBalanceFromDate::run($payment->date->format('Y-m-d'));
    }
}
