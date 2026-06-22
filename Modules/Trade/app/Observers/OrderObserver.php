<?php

namespace Modules\Trade\Observers;

use Illuminate\Support\Facades\DB;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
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

        // Agar status o'zgargan bo'lsa, warehouse balance va qurilma statuslarini qayta hisoblash
        if ($order->wasChanged('status')) {
            CalculateWarehouseBalanceFromDate::run($order->date);
            $this->recalcOrderDevices($order);
        }
    }

    /**
     * Shu buyurtmaga bog'langan qurilmalarning statusini qayta hisoblash
     * (buyurtma statusiga qarab Reserved/Sold; bo'shasa InStock/Pending).
     */
    protected function recalcOrderDevices(Order $order): void
    {
        $deviceIds = DB::table('order_item_devices as oid')
            ->join('order_items as oi', 'oi.id', '=', 'oid.order_item_id')
            ->where('oi.order_id', $order->id)
            ->pluck('oid.device_id')
            ->all();

        if ($deviceIds !== []) {
            RecalculateDeviceStatuses::run($deviceIds);
        }
    }

    /**
     * Handle the Order "deleting" event.
     * Order o'chirilishdan OLDIN payment'lar va items'larni soft-delete qilish.
     * Bu CASCADE constraint ishlamasdan oldin ularni o'chirib,
     * debt_ledger va warehouse_balances'da to'g'ri yozuvlar qolishini ta'minlaydi.
     */
    public function deleting(Order $order): void
    {
        // Order'ga bog'langan payment'larni soft-delete qilish
        $order->payments()->each(function ($payment) {
            $payment->delete();
        });

        // Order items larni ham soft-delete qilish
        // Har bir item uchun OrderItemObserver::deleted() chaqiriladi
        // va warehouse balance yangilanadi
        $order->items()->each(function ($item) {
            $item->delete();
        });
    }

    /**
     * Handle the Order "deleted" event.
     */
    public function deleted(Order $order): void
    {
        // Customer accounting'ni qayta hisoblash
        $this->customerAccountingService->handleOrderDeleted($order);

        // Warehouse balance'ni qayta hisoblash
        CalculateWarehouseBalanceFromDate::run($order->date);

        // Bog'langan qurilmalar bo'shaydi (band/sotilgan -> InStock/Pending)
        $this->recalcOrderDevices($order);
    }

    /**
     * Handle the Order "restored" event.
     */
    public function restored(Order $order): void
    {
        // Order'ga bog'langan payment'larni restore qilish
        $order->payments()->onlyTrashed()->each(function ($payment) {
            $payment->restore();
        });

        // Order items'larni restore qilish
        $order->items()->onlyTrashed()->each(function ($item) {
            $item->restore();
        });

        // Same as created
        $this->created($order);

        // Warehouse balance'ni qayta hisoblash
        CalculateWarehouseBalanceFromDate::run($order->date);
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
