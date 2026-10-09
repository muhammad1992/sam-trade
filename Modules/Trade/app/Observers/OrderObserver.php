<?php

namespace Modules\Trade\Observers;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\CustomerAccountingService;
use Modules\Trade\Services\DeviceStatusService;
use Modules\Trade\Services\OrderService;

class OrderObserver
{
    public function __construct(
        protected OrderService $orderService,
        protected CustomerAccountingService $customerAccountingService,
        protected DeviceStatusService $deviceStatusService,
    ) {}

    public function created(Order $order): void
    {
        $this->orderService->updateCachedFields($order);
        $this->customerAccountingService->handleOrderCreated($order);
    }

    public function updated(Order $order): void
    {
        $statusChanged = $order->wasChanged('status');
        $previousStatus = (int) $order->getRawOriginal('status');
        $previousCustomerId = $order->getOriginal('customer_id');
        $previousDate = $order->getOriginal('date');

        if ($statusChanged && ! $order->processingDeviceLifecycle) {
            $devices = Device::query()->where('active_order_id', $order->id)->orderBy('id')->lockForUpdate()->get();
            $operationKey = 'order-status:'.Str::uuid();

            if ($order->status === OrderStatusesEnum::COMPLETED) {
                foreach ($devices as $device) {
                    if ($device->status === DeviceStatusEnum::Reserved) {
                        $this->deviceStatusService->sell($device, $order, $operationKey);
                    }
                }
            } elseif ($previousStatus === OrderStatusesEnum::COMPLETED->value && $devices->isNotEmpty()) {
                $operationIds = [];
                foreach ($devices as $device) {
                    $operation = $device->currentStatusOperation;
                    if (! $operation || $operation->operation_type !== 'sale'
                        || $operation->source_type !== $order->getMorphClass() || (int) $operation->source_id !== $order->id) {
                        throw ValidationException::withMessages(['devices' => 'Сначала отмените последующее действие устройства.']);
                    }
                    $operationIds[] = $operation->id;
                }
                $this->deviceStatusService->cancelSource($order, $devices->modelKeys(), 'order-reopened', $operationIds);
            }
        }

        $this->orderService->updateCachedFields($order);
        $this->customerAccountingService->handleOrderUpdated($order, $previousCustomerId, $previousDate);

        if ($statusChanged) {
            CalculateWarehouseBalanceFromDate::run($order->date);
        }
    }

    public function deleting(Order $order): void
    {
        $deviceIds = Device::query()->whereHas('orderItems', fn ($query) => $query->where('order_id', $order->id))->pluck('id')
            ->merge(DeviceStatusOperation::query()->where('source_type', $order->getMorphClass())
                ->where('source_id', $order->id)->whereNull('cancelled_at')->pluck('device_id'))
            ->unique()->values()->all();
        if ($order->isForceDeleting() && ($deviceIds !== [] || DeviceStatusOperation::query()->where('source_type', $order->getMorphClass())->where('source_id', $order->id)->exists())) {
            throw ValidationException::withMessages(['order' => 'Заказ с историей устройств нельзя удалить безвозвратно.']);
        }
        $operationKey = 'order-deleted:'.Str::uuid();
        $this->deviceStatusService->cancelSource($order, $deviceIds, $operationKey);
        $order->device_cancellation_key = $operationKey;
        $order->deleted_relationships = [
            'items' => $order->items()->pluck('id')->all(),
            'payments' => $order->payments()->pluck('id')->all(),
            'changes' => $order->changes()->pluck('id')->all(),
        ];
        $order->saveQuietly();
        $order->processingDeviceLifecycle = true;

        try {
            $order->payments()->each(fn ($payment) => $payment->delete());
            $order->changes()->each(fn ($change) => $change->delete());
            $order->items()->each(function ($item) use ($order): void {
                $item->setRelation('order', $order);
                $item->processingDeviceLifecycle = true;
                $item->delete();
            });
        } finally {
            $order->processingDeviceLifecycle = false;
        }
    }

    public function deleted(Order $order): void
    {
        $this->customerAccountingService->handleOrderDeleted($order);
        CalculateWarehouseBalanceFromDate::run($order->date);
    }

    public function restored(Order $order): void
    {
        if ($order->device_cancellation_key === null && $order->items()->onlyTrashed()->whereHas('devices')->exists()) {
            throw ValidationException::withMessages(['order' => 'Нет истории отмены устройств этого заказа. Требуется проверка старых данных.']);
        }
        $order->processingDeviceLifecycle = true;

        try {
            $order->payments()->onlyTrashed()->whereKey($order->deleted_relationships['payments'] ?? [])->each(fn ($payment) => $payment->restore());
            $order->changes()->onlyTrashed()->whereKey($order->deleted_relationships['changes'] ?? [])->each(fn ($change) => $change->restore());
            $order->items()->onlyTrashed()->whereKey($order->deleted_relationships['items'] ?? [])->each(function ($item) use ($order): void {
                $item->setRelation('order', $order);
                $item->processingDeviceLifecycle = true;
                $item->restore();
            });
        } finally {
            $order->processingDeviceLifecycle = false;
        }

        $deviceIds = DeviceStatusOperation::query()
            ->where('source_type', $order->getMorphClass())->where('source_id', $order->id)
            ->where('cancellation_reason', $order->device_cancellation_key)
            ->whereNotNull('cancelled_at')->pluck('device_id')->unique()->all();
        $devices = Device::query()->whereKey($deviceIds)->orderBy('id')->lockForUpdate()->get();
        $operationKey = 'order-restored:'.Str::uuid();

        foreach ($devices as $device) {
            $this->deviceStatusService->reserve($device, $order, $operationKey.':reserve');
            if ($order->status === OrderStatusesEnum::COMPLETED) {
                $this->deviceStatusService->sell($device->refresh(), $order, $operationKey.':sell');
            }
        }

        $this->created($order);
        CalculateWarehouseBalanceFromDate::run($order->date);
    }
}
