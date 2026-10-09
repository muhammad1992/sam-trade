<?php

namespace Modules\Trade\Observers;

use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Services\CurrencyRateService;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderChange;
use Modules\Trade\Services\CustomerAccountingService;
use Modules\Trade\Services\OrderService;

class OrderChangeObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected CustomerAccountingService $customerAccountingService,
        protected CurrencyRateService $currencyRateService
    ) {}

    /**
     * Kurs kiritilmagan bo'lsa, qaytim sanasidagi jadval kursi yoziladi.
     */
    public function saving(OrderChange $orderChange): void
    {
        if (blank($orderChange->exchange_rate)) {
            $orderChange->exchange_rate = $this->currencyRateService->usdRate($orderChange->date->toDateString());
        }
    }

    /**
     * Handle the OrderChange "created" event.
     */
    public function created(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        // Update order cached fields
        if ($orderChange->order) {
            $this->orderService->updateCachedFields($orderChange->order);
        }

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handleOrderChangeCreated($orderChange);

        // Recalculate cashbox balance
        if ($orderChange->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($orderChange->date);
        }
    }

    /**
     * Handle the OrderChange "updated" event.
     */
    public function updated(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        // Update order cached fields
        if ($orderChange->order) {
            $this->orderService->updateCachedFields($orderChange->order);
        }

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handleOrderChangeUpdated($orderChange);

        // Recalculate cashbox balance (old and new)
        $oldCashboxId = $orderChange->getOriginal('cashbox_id');
        $oldDate = $orderChange->getOriginal('date');

        if ($oldCashboxId && $oldCashboxId !== $orderChange->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($oldDate);
        }

        if ($orderChange->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($orderChange->date);
        }
    }

    /**
     * Handle the OrderChange "deleted" event.
     */
    public function deleted(OrderChange $orderChange): void
    {
        $orderChange->load('order');

        // Update order cached fields
        if ($orderChange->order) {
            $this->orderService->updateCachedFields($orderChange->order);
        }

        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handleOrderChangeDeleted($orderChange);

        // Recalculate cashbox balance
        if ($orderChange->cashbox_id) {
            CalculateCashboxBalanceFromDate::run($orderChange->date);
        }
    }

    /**
     * Handle the OrderChange "restored" event.
     */
    public function restored(OrderChange $orderChange): void {}

    /**
     * Handle the OrderChange "force deleted" event.
     */
    public function forceDeleted(OrderChange $orderChange): void {}
}
