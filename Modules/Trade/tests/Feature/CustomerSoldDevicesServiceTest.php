<?php

use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\OrderItemDevice;
use Modules\Trade\Services\CustomerSoldDevicesService;
use Modules\Trade\Services\DeviceModelResolver;

require_once __DIR__.'/CustomerSoldDevicesHelpers.php';

beforeEach(function () {
    soldDevicesCurrency();
    $this->customer = Customer::query()->create(['name' => 'Клиент A', 'status' => true]);
    $this->otherCustomer = Customer::query()->create(['name' => 'Клиент B', 'status' => true]);
    $this->good = soldDevicesGood(1);
    $this->concentrator = soldDevicesGood(2, 'Концентратор');
    $this->service = app(CustomerSoldDevicesService::class);
});

it('includes exactly the resolver map and concentrator without duplicates', function () {
    expect(app(DeviceModelResolver::class)->deviceModelIds())
        ->toEqualCanonicalizing([1, 41, 42, 36, 11, 46, 45, 44, 39, 20, 43, 40, 2]);
});

it('counts quantities including unnumbered devices in a single summary query', function () {
    $device = Device::factory()->create(['model_id' => $this->good->id]);
    $order = soldDevicesOrder($this->customer);
    soldDevicesItem($order, $this->good, 5, [$device]);
    soldDevicesItem($order, $this->concentrator, 3);
    soldDevicesItem(soldDevicesOrder($this->customer), $this->good, 4, [$device]);
    soldDevicesItem($order, soldDevicesGood(100, 'GPRS Модуль KaiFa'), 1706, [$device]);
    soldDevicesItem(soldDevicesOrder($this->otherCustomer), $this->good, 20, [$device]);

    $connection = $order->getConnection();
    $connection->enableQueryLog();
    $connection->flushQueryLog();
    $summary = $this->service->summary($this->customer->id);
    $queries = $connection->getQueryLog();
    $connection->disableQueryLog();

    expect($summary)->toBe(['total' => 12.0, 'with_number' => 2, 'without_number' => 10.0])
        ->and($queries)->toHaveCount(1)
        ->and($this->service->total($this->customer->id))->toBe(12.0)
        ->and($this->service->query($this->customer->id)->count())->toBe(2);
});

it('returns zero totals and no rows for a customer without sales', function () {
    expect($this->service->summary($this->customer->id))
        ->toBe(['total' => 0.0, 'with_number' => 0, 'without_number' => 0.0])
        ->and($this->service->query($this->customer->id)->count())->toBe(0);
});

it('excludes unfinished and deleted sales and deleted lines from every result', function (string $excluded) {
    $device = Device::factory()->create(['model_id' => $this->good->id]);
    $order = soldDevicesOrder($this->customer);
    $item = soldDevicesItem($order, $this->good, 5, [$device]);

    match ($excluded) {
        'new' => $order->updateQuietly(['status' => OrderStatusesEnum::NEW]),
        'processing' => $order->updateQuietly(['status' => OrderStatusesEnum::PROCESSING]),
        'order' => $order->forceFill(['deleted_at' => now()])->saveQuietly(),
        'item' => $item->forceFill(['deleted_at' => now()])->saveQuietly(),
    };

    expect($this->service->summary($this->customer->id))
        ->toBe(['total' => 0.0, 'with_number' => 0, 'without_number' => 0.0])
        ->and($this->service->total($this->customer->id))->toBe(0.0)
        ->and($this->service->query($this->customer->id)->count())->toBe(0);
})->with(['new', 'processing', 'order', 'item']);

it('keeps returned devices and separate sales rows with their historical product', function () {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'status' => DeviceStatusEnum::Sold]);
    $first = soldDevicesItem(soldDevicesOrder($this->customer), $this->good, 1, [$device]);
    $second = soldDevicesItem(soldDevicesOrder($this->customer), $this->good, 1, [$device]);
    $device->updateQuietly(['status' => DeviceStatusEnum::InStock, 'model_id' => $this->concentrator->id]);

    $rows = $this->service->query($this->customer->id)->orderBy('id')->get();

    expect($rows)->toHaveCount(2)
        ->and($rows->modelKeys())->toHaveCount(2)
        ->and($rows->pluck('order_item_id')->all())->toBe([$first->id, $second->id])
        ->and($rows->first()->orderItem->item->id)->toBe($this->good->id)
        ->and($rows->first()->device->status)->toBe(DeviceStatusEnum::InStock)
        ->and($this->service->summary($this->customer->id))
        ->toBe(['total' => 2.0, 'with_number' => 2, 'without_number' => 0.0])
        ->and($this->service->otherCustomerNames($rows->first(), $this->customer->id))->toBe([]);
});

it('marks another customer sale only when the active owner is not this customer', function (bool $legacy, OrderStatusesEnum $otherStatus) {
    $device = Device::factory()->create(['model_id' => $this->good->id]);
    $orderA = soldDevicesOrder($this->customer);
    $orderB = soldDevicesOrder($this->otherCustomer, $otherStatus);
    soldDevicesItem($orderA, $this->good, 1, [$device]);
    soldDevicesItem($orderB, $this->good, 1, [$device]);
    $device->forceFill(['active_order_id' => $legacy ? null : $orderB->id])->saveQuietly();

    $rowA = $this->service->query($this->customer->id)->sole();
    $rowB = OrderItemDevice::query()->with(['device.activeOrder', 'device.orderItems.order.customer'])
        ->whereHas('orderItem', fn ($query) => $query->where('order_id', $orderB->id))->sole();

    expect($this->service->otherCustomerNames($rowA, $this->customer->id))->toBe(['Клиент B'])
        ->and($this->service->otherCustomerNames($rowB, $this->otherCustomer->id))->toBe($legacy ? ['Клиент A'] : []);
})->with([
    'current owner B' => [false, OrderStatusesEnum::COMPLETED],
    'legacy without owner' => [true, OrderStatusesEnum::COMPLETED],
    'reserved by B' => [false, OrderStatusesEnum::PROCESSING],
]);

it('labels clientless sales and deduplicates other customer names without lazy queries', function () {
    $device = Device::factory()->create(['model_id' => $this->good->id]);
    soldDevicesItem(soldDevicesOrder($this->customer), $this->good, 1, [$device]);
    soldDevicesItem(soldDevicesOrder($this->otherCustomer, OrderStatusesEnum::NEW), $this->good, 1, [$device]);
    soldDevicesItem(soldDevicesOrder($this->otherCustomer), $this->good, 1, [$device]);
    soldDevicesItem(soldDevicesOrder(null, OrderStatusesEnum::PROCESSING), $this->good, 1, [$device]);

    $row = $this->service->query($this->customer->id)->sole();
    $connection = $device->getConnection();
    $connection->enableQueryLog();
    $connection->flushQueryLog();
    $names = $this->service->otherCustomerNames($row, $this->customer->id);
    $queries = $connection->getQueryLog();
    $connection->disableQueryLog();

    expect($names)->toBe(['Клиент B', 'Без клиента'])
        ->and($queries)->toBe([]);
});

it('ignores deleted other sales and deleted other lines when marking a device', function (string $deleted) {
    $device = Device::factory()->create(['model_id' => $this->good->id]);
    soldDevicesItem(soldDevicesOrder($this->customer), $this->good, 1, [$device]);
    $order = soldDevicesOrder($this->otherCustomer);
    $item = soldDevicesItem($order, $this->good, 1, [$device]);
    ($deleted === 'order' ? $order : $item)->forceFill(['deleted_at' => now()])->saveQuietly();

    $row = $this->service->query($this->customer->id)->sole();
    expect($this->service->otherCustomerNames($row, $this->customer->id))->toBe([]);
})->with(['order', 'item']);

it('splits factory numbers exactly preserving input order and leading zeros', function (string $input, array $expected) {
    expect($this->service->parseFactoryNumbers($input))->toBe($expected);
})->with([
    'mixed separators and duplicates' => [" 001,002;001\n003\t004\r\n002  ", ['001', '002', '003', '004']],
    'empty' => [" \n,;\t", []],
    'zero' => ['0;00;0', ['0', '00']],
]);
