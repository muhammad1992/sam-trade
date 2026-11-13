<?php

use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Console\ReconcileMa309pInventory;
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
    $this->travelTo(Carbon::parse('2026-11-01 10:00:00'));
    mobileCurrency();
    $good = GoodFactory::new()->create(['id' => 11, 'name' => '80А 3-Фазный MA309P']);
    $this->warehouse = Warehouse::factory()->create();
    foreach (ReconcileMa309pInventory::OLD_STOCK as $number) {
        Device::factory()->create([
            'factory_number' => $number, 'barcode' => $number, 'model_id' => 11, 'status' => DeviceStatusEnum::InStock,
        ]);
    }
    $this->oldDevices = Device::query()->orderBy('id')->get();
    $this->order = Order::withoutEvents(fn (): Order => Order::create([
        'date' => '2026-11-01', 'warehouse_id' => $this->warehouse->id,
        'status' => OrderStatusesEnum::COMPLETED,
    ]));
    $this->item = OrderItem::withoutEvents(fn (): OrderItem => OrderItem::create([
        'order_id' => $this->order->id, 'item_id' => 11, 'warehouse_id' => $this->warehouse->id,
        'amount' => 121, 'price' => 1000000,
    ]));
    $this->item->devices()->attach($this->oldDevices->take(121)->modelKeys());
    $this->baseline = app(DeviceStatusService::class)->baseline($this->oldDevices->last());

    $this->travelTo(Carbon::parse('2026-11-12 10:27:02'));
    $this->receipt = Receipt::withoutEvents(fn (): Receipt => Receipt::factory()->create([
        'id' => 337, 'date' => '2026-11-12', 'amount' => 312, 'item_id' => $good->id,
        'warehouse_id' => $this->warehouse->id,
    ]));
    $inStock = Device::factory()->count(198)->create(['model_id' => 11, 'status' => DeviceStatusEnum::InStock]);
    $sold = Device::factory()->count(114)->create(['model_id' => 11, 'status' => DeviceStatusEnum::Sold]);
    $this->receipt->devices()->attach([...$inStock->modelKeys(), ...$sold->modelKeys()]);
    WarehouseBalance::query()->create([
        'date' => '2026-11-12', 'warehouse_id' => $this->warehouse->id, 'item_id' => 11, 'amount' => 198,
    ]);
    $this->travelTo(Carbon::parse('2026-11-13 12:00:00'));
});

it('previews only the 140 old devices without changing any data', function (): void {
    $before = Device::query()->orderBy('id')->get()->toArray();
    $history = DeviceStatusOperation::query()->get()->toArray();
    $this->artisan('trade:reconcile-ma309p-inventory')
        ->expectsOutput('Mark sold: 140; linked to completed orders: 121. Receipt #337 is preserved.')
        ->assertSuccessful();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before)
        ->and(DeviceStatusOperation::query()->get()->toArray())->toBe($history);
});

it('marks old stock sold while preserving the recent receipt accounting and history count', function (): void {
    $recent = $this->receipt->devices()->orderBy('devices.id')->get()->toArray();
    $balances = WarehouseBalance::query()->get()->toArray();
    $order = $this->order->fresh()->getAttributes();
    $item = $this->item->fresh()->getAttributes();
    $receipt = $this->receipt->fresh()->getAttributes();
    $ids = DeviceStatusOperation::query()->pluck('id')->all();
    $pending = Device::factory()->create(['model_id' => 11, 'status' => DeviceStatusEnum::Pending]);
    $other = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);

    $this->artisan('trade:reconcile-ma309p-inventory', ['--apply' => true])->assertSuccessful();
    $old = Device::query()->whereKey($this->oldDevices->modelKeys())->get();
    expect($old->where('status', DeviceStatusEnum::Sold))->toHaveCount(140)
        ->and($old->where('active_order_id', $this->order->id))->toHaveCount(121)
        ->and($old->whereNull('active_order_id'))->toHaveCount(19)
        ->and($this->receipt->devices()->orderBy('devices.id')->get()->toArray())->toBe($recent)
        ->and(WarehouseBalance::query()->get()->toArray())->toBe($balances)
        ->and($this->order->fresh()->getAttributes())->toBe($order)
        ->and($this->item->fresh()->getAttributes())->toBe($item)
        ->and($this->receipt->fresh()->getAttributes())->toBe($receipt)
        ->and(DeviceStatusOperation::query()->pluck('id')->all())->toBe($ids)
        ->and($this->baseline->fresh()->after_state['status'])->toBe(DeviceStatusEnum::Sold->value)
        ->and($pending->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($other->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_payments', 0);
    $this->assertDatabaseCount('debt_ledgers', 0);
    $this->assertDatabaseCount('order_item_devices', 121);

    app(DeviceStatusService::class)->rebuild($this->oldDevices->last());
    expect($this->oldDevices->last()->fresh()->status)->toBe(DeviceStatusEnum::Sold);
    $before = Device::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:reconcile-ma309p-inventory', ['--apply' => true])
        ->expectsOutput('Nothing to change.')->assertSuccessful();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before);
});

it('rejects conflicting data without partially updating old stock', function (string $change): void {
    $device = $this->oldDevices->first();
    match ($change) {
        'receipt deleted' => $this->receipt->forceFill(['deleted_at' => now()])->saveQuietly(),
        'receipt amount' => $this->receipt->updateQuietly(['amount' => 311]),
        'receipt member' => $this->receipt->devices()->attach($device),
        'reserved' => $device->updateQuietly(['status' => DeviceStatusEnum::Reserved]),
        'recently changed' => $device->touch(),
        'unfinished sale' => $this->order->updateQuietly(['status' => OrderStatusesEnum::PROCESSING]),
        'missing serial' => $device->updateQuietly(['factory_number' => 'not-in-snapshot']),
        'cancelled baseline' => $this->baseline->update(['cancelled_at' => now()]),
    };
    $before = Device::query()->orderBy('id')->get()->toArray();
    $history = DeviceStatusOperation::query()->get()->toArray();
    $this->artisan('trade:reconcile-ma309p-inventory', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before)
        ->and(DeviceStatusOperation::query()->get()->toArray())->toBe($history);
})->with(['receipt deleted', 'receipt amount', 'receipt member', 'reserved', 'recently changed', 'unfinished sale', 'missing serial', 'cancelled baseline']);

it('rolls back earlier device updates if the existing history update fails', function (): void {
    DeviceStatusOperation::updating(function (): void {
        throw ValidationException::withMessages(['history' => 'History write failed.']);
    });
    $before = Device::query()->orderBy('id')->get()->toArray();
    $history = DeviceStatusOperation::query()->get()->toArray();
    $this->artisan('trade:reconcile-ma309p-inventory', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before)
        ->and(DeviceStatusOperation::query()->get()->toArray())->toBe($history);
});

it('does not reapply the correction after a device becomes available again', function (): void {
    $this->artisan('trade:reconcile-ma309p-inventory', ['--apply' => true])->assertSuccessful();
    $device = $this->oldDevices->first()->fresh();
    $device->forceFill(['status' => DeviceStatusEnum::InStock, 'active_order_id' => null])->saveQuietly();
    $before = Device::query()->orderBy('id')->get()->toArray();

    $this->artisan('trade:reconcile-ma309p-inventory', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before);
});
