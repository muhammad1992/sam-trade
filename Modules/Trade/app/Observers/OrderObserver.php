<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Models\Order;

class OrderObserver
{
    public function created(Order $order): void
    {
        $order->calculateDebt();
    }

    public function updated(Order $order): void
    {
        $order->calculateDebt();
    }

    public function deleted(Order $order): void
    {

    }

    public function restored(Order $order): void
    {

    }

    public function forceDeleted(Order $order): void
    {

    }
}
