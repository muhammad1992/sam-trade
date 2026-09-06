<?php

namespace Modules\Trade\Observers;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\CustomerAccountingService;
use Modules\Trade\Services\DeviceStatusService;
use Modules\Trade\Services\OrderService;

class OrderItemObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected CustomerAccountingService $customerAccountingService,
        protected DeviceStatusService $deviceStatusService,
    ) {}

    public function updating(OrderItem $orderItem): void
    {
        if ($orderItem->isDirty('amount') && $orderItem->devices()->count() > (float) $orderItem->amount) {
            throw ValidationException::withMessages([
                'amount' => 'Количество заводских номеров не может превышать количество товара.',
            ]);
        }
    }

    public function deleting(OrderItem $orderItem): void
    {
        $orderItem->loadMissing('order');
        if (! $orderItem->processingDeviceLifecycle && $orderItem->order && ! $orderItem->order->processingDeviceLifecycle) {
            $deviceIds = $orderItem->devices()->pluck('devices.id')->all();
            if ($deviceIds !== []) {
                $operationKey = 'order-item-deleted:'.Str::uuid();
                $this->deviceStatusService->cancelSource($orderItem->order, $deviceIds, $operationKey);
                $orderItem->device_cancellation_key = $operationKey;
                $orderItem->saveQuietly();
            }
        }
    }

    /**
     * Handle the OrderItem "created" event.
     */
    public function created(OrderItem $orderItem): void
    {
        $orderItem->loadMissing('order');

        if ($orderItem->order) {
            // Update order cached fields
            $this->orderService->updateCachedFields($orderItem->order);

            // Customer accounting'ni qayta hisoblash
            $this->customerAccountingService->handleOrderItemChanged($orderItem);
        }

        $this->handleOrderItemChange($orderItem);
    }

    /**
     * Handle the OrderItem "updated" event.
     */
    public function updated(OrderItem $orderItem): void
    {
        // Same as created
        $this->created($orderItem);
    }

    /**
     * Handle the OrderItem "deleted" event.
     */
    public function deleted(OrderItem $orderItem): void
    {
        $orderItem->loadMissing('order');

        if ($orderItem->order) {
            // Update order cached fields
            $this->orderService->updateCachedFields($orderItem->order);

            // Customer accounting'ni qayta hisoblash
            $this->customerAccountingService->handleOrderItemChanged($orderItem);
        }

        $this->handleOrderItemChange($orderItem);
    }

    /**
     * Handle the OrderItem "restored" event.
     */
    public function restored(OrderItem $orderItem): void
    {
        $orderItem->loadMissing('order');
        if (! $orderItem->processingDeviceLifecycle && $orderItem->order && ! $orderItem->order->processingDeviceLifecycle) {
            if ($orderItem->device_cancellation_key === null && $orderItem->devices()->exists()) {
                throw ValidationException::withMessages(['order' => 'Нет истории отмены устройств этой строки.']);
            }
            $operationKey = 'order-item-restored:'.Str::uuid();
            if ($orderItem->order->trashed()) {
                throw ValidationException::withMessages(['order' => 'Сначала восстановите заказ.']);
            }
            $deviceIds = DeviceStatusOperation::query()
                ->where('source_type', $orderItem->order->getMorphClass())->where('source_id', $orderItem->order_id)
                ->where('cancellation_reason', $orderItem->device_cancellation_key)
                ->whereNotNull('cancelled_at')->pluck('device_id')->unique()->all();
            foreach (Device::query()->whereKey($deviceIds)->orderBy('id')->lockForUpdate()->get() as $device) {
                $this->deviceStatusService->reserve($device, $orderItem->order, $operationKey.':reserve');
                if ($orderItem->order->status === OrderStatusesEnum::COMPLETED) {
                    $this->deviceStatusService->sell($device->refresh(), $orderItem->order, $operationKey.':sell');
                }
            }
        }
        $this->handleOrderItemChange($orderItem);
    }

    /**
     * Handle the OrderItem "force deleted" event.
     */
    public function forceDeleted(OrderItem $orderItem): void
    {
        $this->handleOrderItemChange($orderItem);
    }

    protected function handleOrderItemChange(OrderItem $orderItem): void
    {
        if (! $orderItem->order || $orderItem->order->trashed()) {
            return;
        }

        $order = $orderItem->order;

        // Step 3: Recalculate warehouse balance (inventory tracking)
        CalculateWarehouseBalanceFromDate::run($order->date);
    }
}
