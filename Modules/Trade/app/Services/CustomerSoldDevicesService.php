<?php

namespace Modules\Trade\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\OrderItemDevice;

class CustomerSoldDevicesService
{
    public function __construct(private DeviceModelResolver $resolver) {}

    public function total(int $customerId): float
    {
        return (float) $this->orderItemsQuery($customerId)->sum('amount');
    }

    /** @return array{total: float, with_number: int, without_number: float} */
    public function summary(int $customerId): array
    {
        $summary = $this->orderItemsQuery($customerId)->toBase()
            ->selectRaw('COALESCE(SUM(order_items.amount), 0) AS total')
            ->selectSub($this->query($customerId)->selectRaw('COUNT(*)'), 'with_number')
            ->first();
        $total = (float) $summary->total;
        $withNumber = (int) $summary->with_number;

        return [
            'total' => $total,
            'with_number' => $withNumber,
            'without_number' => $total - $withNumber,
        ];
    }

    /** @return Builder<OrderItemDevice> */
    public function query(int $customerId): Builder
    {
        return OrderItemDevice::query()
            ->whereIn('order_item_id', $this->orderItemsQuery($customerId)->select('order_items.id'))
            ->with([
                'orderItem.item',
                'orderItem.order',
                'device.activeOrder' => fn (BelongsTo $query): BelongsTo => $query->withTrashed(),
                'device.orderItems' => fn (BelongsToMany $query): BelongsToMany => $query
                    ->whereHas('order', fn (Builder $query): Builder => $query->whereNull('orders.deleted_at')),
                'device.orderItems.order.customer',
            ]);
    }

    /** @return list<string> */
    public function otherCustomerNames(OrderItemDevice $record, int $customerId): array
    {
        $device = $record->device;

        if ($device->activeOrder?->customer_id === $customerId) {
            return [];
        }

        return $device->orderItems
            ->filter(fn (OrderItem $item): bool => $item->order !== null
                && ! $item->order->trashed()
                && $item->order->customer_id !== $customerId)
            ->map(fn (OrderItem $item): string => $item->order->customer_id === null
                ? 'Без клиента'
                : $item->order->customer->name)
            ->unique()->values()->all();
    }

    /** @return list<string> */
    public function parseFactoryNumbers(string $text): array
    {
        return array_values(array_unique(preg_split('/[\s,;]+/u', $text, flags: PREG_SPLIT_NO_EMPTY)));
    }

    /** @return Builder<OrderItem> */
    private function orderItemsQuery(int $customerId): Builder
    {
        return OrderItem::query()
            ->whereIn('item_id', $this->resolver->deviceModelIds())
            ->whereHas('order', fn (Builder $query): Builder => $query
                ->where('customer_id', $customerId)
                ->where('status', OrderStatusesEnum::COMPLETED)
                ->whereNull('orders.deleted_at'));
    }
}
