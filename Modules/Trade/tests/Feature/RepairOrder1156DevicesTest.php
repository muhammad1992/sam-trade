<?php

use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Console\RepairOrder1156Devices;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\DeviceStatusService;

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

beforeEach(function (): void {
    mobileCurrency();
    GoodFactory::new()->create(['id' => 39, 'name' => '5A 3 фазный MA310U-PLC']);
    $warehouse = Warehouse::factory()->create();
    $this->order = Order::withoutEvents(function () use ($warehouse): Order {
        $order = new Order([
            'date' => '2026-09-07', 'warehouse_id' => $warehouse->id,
            'status' => OrderStatusesEnum::COMPLETED, 'total_amount' => 10000000,
        ]);
        $order->id = 1156;
        $order->save();

        return $order;
    });
    $this->item = OrderItem::withoutEvents(function () use ($warehouse): OrderItem {
        $item = new OrderItem([
            'order_id' => 1156, 'item_id' => 39, 'warehouse_id' => $warehouse->id,
            'amount' => 4, 'price' => 2500000,
        ]);
        $item->id = 2104;
        $item->save();

        return $item;
    });
    foreach (RepairOrder1156Devices::SNAPSHOT as $number => $operationId) {
        $device = Device::factory()->create([
            'model_id' => 39, 'factory_number' => $number, 'barcode' => $number, 'status' => DeviceStatusEnum::InStock,
        ]);
        $operation = DeviceStatusOperation::factory()->create([
            'id' => $operationId, 'device_id' => $device->id, 'operation_type' => 'placement',
        ]);
        $device->forceFill(['current_status_operation_id' => $operation->id])->saveQuietly();
        $this->item->devices()->attach($device);
    }
    $this->devices = $this->item->devices()->orderBy('devices.id')->get();
    WarehouseBalance::query()->create([
        'date' => '2026-09-07', 'warehouse_id' => $warehouse->id, 'item_id' => 39, 'amount' => 0,
    ]);
});

it('previews without changing devices or operation snapshots', function (): void {
    $before = Device::query()->orderBy('id')->get()->toArray();
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:repair-order-1156-devices')
        ->expectsOutput('Repair: 4 devices; completed order: #1156. No new history or accounting documents.')
        ->assertSuccessful();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before)
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});

it('restores the four sale links and existing snapshots without touching accounting or other devices', function (): void {
    $other = Device::factory()->create(['model_id' => 39, 'status' => DeviceStatusEnum::InStock]);
    $otherBefore = $other->fresh()->getAttributes();
    $order = $this->order->fresh()->getAttributes();
    $item = $this->item->fresh()->getAttributes();
    $balances = WarehouseBalance::query()->get()->toArray();
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->keyBy('id');

    $this->artisan('trade:repair-order-1156-devices', ['--apply' => true])->assertSuccessful();
    foreach ($this->devices as $device) {
        $device->refresh();
        $operation = $device->currentStatusOperation;
        $expected = $history[$operation->id]->after_state;
        $expected['status'] = DeviceStatusEnum::Sold->value;
        $expected['active_order_id'] = 1156;
        expect($device->status)->toBe(DeviceStatusEnum::Sold)
            ->and($device->active_order_id)->toBe(1156)
            ->and($operation->after_state)->toBe($expected)
            ->and($operation->before_state)->toBe($history[$operation->id]->before_state)
            ->and($operation->operation_type)->toBe('placement');
        app(DeviceStatusService::class)->rebuild($device);
        expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold)
            ->and($device->fresh()->active_order_id)->toBe(1156);
    }
    expect($this->order->fresh()->getAttributes())->toBe($order)
        ->and($this->item->fresh()->getAttributes())->toBe($item)
        ->and(WarehouseBalance::query()->get()->toArray())->toBe($balances)
        ->and($other->fresh()->getAttributes())->toBe($otherBefore);
    $this->assertDatabaseCount('device_status_operations', 4);
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_item_devices', 4);
    $this->assertDatabaseCount('order_payments', 0);
    $this->assertDatabaseCount('debt_ledgers', 0);

    $before = Device::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:repair-order-1156-devices', ['--apply' => true])->expectsOutput('Nothing to change.')->assertSuccessful();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before);
});

it('refuses changed sales or devices without any partial writes', function (string $change): void {
    $device = $this->devices->first();
    match ($change) {
        'deleted order' => $this->order->forceFill(['deleted_at' => now()])->saveQuietly(),
        'unfinished order' => $this->order->updateQuietly(['status' => OrderStatusesEnum::PROCESSING]),
        'deleted line' => $this->item->forceFill(['deleted_at' => now()])->saveQuietly(),
        'quantity' => $this->item->updateQuietly(['amount' => 5]),
        'membership' => $this->item->devices()->detach($device),
        'reserved' => $device->updateQuietly(['status' => DeviceStatusEnum::Reserved]),
        'new operation' => app(DeviceStatusService::class)->recordPlacement($device, $device, 'newer', null),
        'cancelled history' => $device->currentStatusOperation->update(['cancelled_at' => now()]),
    };
    $before = Device::query()->orderBy('id')->get()->toArray();
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:repair-order-1156-devices', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before)
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
})->with(['deleted order', 'unfinished order', 'deleted line', 'quantity', 'membership', 'reserved', 'new operation', 'cancelled history']);

it('rolls back device and snapshot updates together on failure', function (): void {
    $lastId = $this->devices->last()->id;
    DeviceStatusOperation::updating(function (DeviceStatusOperation $operation) use ($lastId): void {
        if ($operation->device_id === $lastId) {
            throw ValidationException::withMessages(['history' => 'Write failed.']);
        }
    });
    $before = Device::query()->orderBy('id')->get()->toArray();
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:repair-order-1156-devices', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before)
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});
