<?php

namespace Modules\Trade\Observers;

use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderPayment;

class OrderObserver
{
    public function created(Order $order): void
    {
        $order->calculateDebt();
    }

    public function updated(Order $order): void
    {
        $order->calculateDebt();

        CalculateWarehouseBalanceFromDate::run($order->date);
        if (!$order->originalIsEquivalent('date')) {
            // If the date has changed, recalculate warehouse balance
            CalculateWarehouseBalanceFromDate::run($order->getOriginal('date'));
        }
    }

    /**
     * Handle the Repair "deleting" event.
     */
    public function deleting(Order $order): void
    {
//        $user_id = auth()->id();
//        if ($user_id) {
//            $repair->updateQuietly(['deleted_by' => $user_id]);
//        }

        if ($order->items()->exists()) {
            $order->items()->each(function (OrderItem $payment) {
                $payment->delete();
            });
        }

        if ($order->payments()->exists()) {
            $order->payments()->each(function (OrderPayment $usedPart) {
                $usedPart->delete();
            });
        }
    }

    public function deleted(Order $order): void
    {
        CalculateWarehouseBalanceFromDate::run($order->date);
    }

    public function restored(Order $order): void
    {
        CalculateWarehouseBalanceFromDate::run($order->date);
    }

    public function forceDeleted(Order $order): void
    {
        CalculateWarehouseBalanceFromDate::run($order->date);
    }
}
