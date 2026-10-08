<?php

use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;

function soldDevicesCurrency(): void
{
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
}

function soldDevicesGood(int $id, string $name = 'Счётчик KAIFA'): Good
{
    $good = GoodFactory::new()->make(['name' => $name]);
    $good->id = $id;
    $good->save();

    return $good;
}

function soldDevicesOrder(?Customer $customer, OrderStatusesEnum $status = OrderStatusesEnum::COMPLETED, string $date = '2026-10-08'): Order
{
    return Order::withoutEvents(fn (): Order => Order::query()->create([
        'customer_id' => $customer?->id,
        'warehouse_id' => Warehouse::factory()->create()->id,
        'currency_id' => Currency::UZS_ID,
        'status' => $status,
        'date' => $date,
    ]));
}

/** @param list<Device> $devices */
function soldDevicesItem(Order $order, Good $good, int $amount = 1, array $devices = []): OrderItem
{
    $item = OrderItem::withoutEvents(fn (): OrderItem => OrderItem::query()->create([
        'order_id' => $order->id,
        'item_id' => $good->id,
        'warehouse_id' => $order->warehouse_id,
        'amount' => $amount,
        'price' => 1000,
    ]));
    $item->devices()->attach(array_map(fn (Device $device): int => $device->id, $devices));

    return $item;
}
