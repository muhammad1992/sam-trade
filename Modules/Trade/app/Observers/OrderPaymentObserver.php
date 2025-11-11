<?php

namespace Modules\Trade\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderPayment;
use Modules\Trade\Services\CustomerAccountingService;
use Modules\Trade\Services\OrderService;

class OrderPaymentObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected CustomerAccountingService $customerAccountingService
    ) {
    }

    /**
     * Handle the OrderPayment "creating" event.
     * This runs before the payment is saved to database.
     */
    public function creating(OrderPayment $orderPayment): void
    {

    }

    /**
     * Handle the OrderPayment "created" event.
     */
    public function created(OrderPayment $orderPayment): void
    {
        $orderPayment->load('order');

        // Update order cached fields
        if ($orderPayment->order) {
            $this->orderService->updateCachedFields($orderPayment->order);
        }

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handlePaymentCreated($orderPayment);

        // Recalculate cashbox balance
        if ($orderPayment->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($orderPayment->cashbox_id, $orderPayment->date);
        }
    }

    /**
     * Handle the OrderPayment "updated" event.
     */
    public function updated(OrderPayment $orderPayment): void
    {
        $orderPayment->load('order');

        // Update order cached fields
        if ($orderPayment->order) {
            $this->orderService->updateCachedFields($orderPayment->order);
        }

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handlePaymentUpdated($orderPayment);

        // Recalculate cashbox balance (old and new)
        $oldCashboxId = $orderPayment->getOriginal('cashbox_id');
        $oldDate = $orderPayment->getOriginal('date');

        if ($oldCashboxId && $oldCashboxId !== $orderPayment->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($oldCashboxId, $oldDate);
        }

        if ($orderPayment->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($orderPayment->cashbox_id, $orderPayment->date);
        }
    }

    /**
     * Handle the OrderPayment "deleted" event.
     */
    public function deleted(OrderPayment $orderPayment): void
    {
        $orderPayment->load('order');

        // Update order cached fields
        if ($orderPayment->order) {
            $this->orderService->updateCachedFields($orderPayment->order);
        }

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handlePaymentDeleted($orderPayment);

        // Recalculate cashbox balance
        if ($orderPayment->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($orderPayment->cashbox_id, $orderPayment->date);
        }
    }

    /**
     * Handle the OrderPayment "restored" event.
     */
    public function restored(OrderPayment $orderPayment): void
    {
        // Same as created
        $this->created($orderPayment);
    }

    /**
     * Handle the OrderPayment "force deleted" event.
     */
    public function forceDeleted(OrderPayment $orderPayment): void
    {
        // Same as deleted but permanent
        $this->deleted($orderPayment);
    }

}
