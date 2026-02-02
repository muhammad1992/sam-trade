<?php

namespace Modules\Trade\Observers;

use Modules\Trade\Models\Order;
use Modules\Trade\Services\CustomerAccountingService;
use Modules\Trade\Services\OrderService;

class OrderObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected CustomerAccountingService $customerAccountingService
    ) {}

    /**
     * Handle the Order "created" event.
     */
    public function created(Order $order): void
    {
        // Update cached fields
        $this->orderService->updateCachedFields($order);

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handleOrderCreated($order);
    }

    /**
     * Handle the Order "updated" event.
     */
    public function updated(Order $order): void
    {
        // Update cached fields
        $this->orderService->updateCachedFields($order);

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handleOrderUpdated($order);
    }

    /**
     * Handle the Order "deleting" event.
     * Order o'chirilishdan OLDIN payment'larni soft-delete qilish.
     * Bu CASCADE constraint ishlamasdan oldin payment'larni o'chirib,
     * debt_ledger'da to'g'ri credit yozuvlari qolishini ta'minlaydi.
     */
    public function deleting(Order $order): void
    {
        // Order'ga bog'langan payment'larni soft-delete qilish
        $order->payments()->each(function ($payment) {
            $payment->delete();
        });
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handleOrderDeleted($order);
    }

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void
    {
        // Same as created
        $this->created($order);
    }

    /**
     * Handle the Order "force deleted" event.
     */
    public function forceDeleted(Order $order): void
    {
        // Same as deleted
        $this->deleted($order);
    }
}
