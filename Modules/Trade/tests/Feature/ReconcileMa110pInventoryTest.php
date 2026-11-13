<?php

use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Console\ReconcileMa110pInventory;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\DeviceHistoryService;
use Modules\Trade\Services\DeviceStatusService;

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

beforeEach(function (): void {
    mobileCurrency();
    $good = GoodFactory::new()->make(['name' => '1-Фазный MA110P']);
    $good->id = 1;
    $good->save();
    $numbers = [...ReconcileMa110pInventory::REMAINING, ...ReconcileMa110pInventory::MISSING, ReconcileMa110pInventory::SOLD];
    foreach ($numbers as $number) {
        Device::factory()->create([
            'model_id' => $good->id, 'factory_number' => $number, 'barcode' => $number,
            'status' => DeviceStatusEnum::InStock,
        ]);
    }
    $this->warehouse = Warehouse::factory()->create();
    $this->order = Order::withoutEvents(function (): Order {
        $order = new Order([
            'date' => '2026-09-05', 'warehouse_id' => $this->warehouse->id,
            'status' => OrderStatusesEnum::COMPLETED, 'total_amount' => 1180000,
        ]);
        $order->id = 1147;
        $order->save();

        return $order;
    });
    $this->item = OrderItem::withoutEvents(fn (): OrderItem => OrderItem::create([
        'order_id' => $this->order->id, 'item_id' => $good->id,
        'warehouse_id' => $this->warehouse->id, 'amount' => 1, 'price' => 1180000,
    ]));
    $this->sold = Device::query()->where('factory_number', ReconcileMa110pInventory::SOLD)->firstOrFail();
    $this->item->devices()->attach($this->sold);
    WarehouseBalance::query()->create([
        'date' => '2026-11-12', 'warehouse_id' => $this->warehouse->id, 'item_id' => 1, 'amount' => 18,
    ]);
});

it('previews the fixed snapshot without writing devices or history', function (): void {
    $before = Device::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:reconcile-ma110p-inventory')
        ->expectsOutput('Keep in stock: 18; mark sold: 96; restore sold: 1.')
        ->expectsOutput('Preview only. Use --apply to record these changes.')
        ->assertSuccessful();

    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before);
    $this->assertDatabaseCount('device_status_operations', 0);
});

it('reconciles the audited devices once while preserving accounting and unrelated devices', function (): void {
    $pending = Device::factory()->create(['model_id' => 1, 'status' => DeviceStatusEnum::Pending]);
    $otherGood = GoodFactory::new()->create(['id' => 2]);
    $other = Device::factory()->create(['model_id' => $otherGood->id, 'status' => DeviceStatusEnum::InStock]);
    $laterStock = Device::factory()->create(['model_id' => 1, 'status' => DeviceStatusEnum::InStock]);
    $orderBefore = $this->order->fresh()->getAttributes();
    $itemBefore = $this->item->fresh()->getAttributes();
    $balances = WarehouseBalance::query()->get()->toArray();

    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertSuccessful();

    expect(Device::query()->whereIn('factory_number', ReconcileMa110pInventory::MISSING)
        ->where('status', DeviceStatusEnum::Sold)->count())->toBe(96)
        ->and(Device::query()->whereIn('factory_number', ReconcileMa110pInventory::REMAINING)
            ->where('status', DeviceStatusEnum::InStock)->count())->toBe(18)
        ->and($this->sold->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($this->sold->fresh()->active_order_id)->toBe(1147)
        ->and($this->order->fresh()->getAttributes())->toBe($orderBefore)
        ->and($this->item->fresh()->getAttributes())->toBe($itemBefore)
        ->and(WarehouseBalance::query()->get()->toArray())->toBe($balances)
        ->and($pending->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($other->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($laterStock->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_payments', 0);
    $this->assertDatabaseCount('debt_ledgers', 0);
    $this->assertDatabaseCount('order_item_devices', 1);

    $missing = Device::query()->where('factory_number', ReconcileMa110pInventory::MISSING[0])->firstOrFail();
    $operation = $missing->currentStatusOperation;
    expect($operation->operation_type)->toBe('adjustment')
        ->and($operation->before_state['status'])->toBe(DeviceStatusEnum::InStock->value)
        ->and($operation->after_state['status'])->toBe(DeviceStatusEnum::Sold->value);
    expect(app(DeviceHistoryService::class)->timeline($missing)
        ->firstWhere('type', 'adjustment')['label'])->toBe('Ручное изменение статуса');

    app(DeviceStatusService::class)->confirm($missing, StockConfirmation::factory()->create(), 'found-later');
    $historyCount = DeviceStatusOperation::query()->count();
    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])
        ->expectsOutput('This inventory snapshot was already applied. No changes made.')->assertSuccessful();
    expect(DeviceStatusOperation::query()->count())->toBe($historyCount)
        ->and($missing->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('rejects changed snapshots before writing anything', function (string $change): void {
    $missing = Device::query()->where('factory_number', ReconcileMa110pInventory::MISSING[0])->firstOrFail();
    match ($change) {
        'status' => $missing->updateQuietly(['status' => DeviceStatusEnum::Reserved]),
        'identity' => $missing->updateQuietly(['barcode' => 'changed']),
        'missing' => $missing->delete(),
        'sale deleted' => $this->order->forceFill(['deleted_at' => now()])->saveQuietly(),
        'sale reserved' => $this->order->updateQuietly(['status' => OrderStatusesEnum::PROCESSING]),
        'sale line deleted' => $this->item->forceFill(['deleted_at' => now()])->saveQuietly(),
        'sale quantity' => $this->item->updateQuietly(['amount' => 2]),
        'unexpected order' => $this->item->devices()->attach($missing),
    };
    $before = Device::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before);
    $this->assertDatabaseCount('device_status_operations', 0);
})->with(['status', 'identity', 'missing', 'sale deleted', 'sale reserved', 'sale line deleted', 'sale quantity', 'unexpected order']);

it('rolls back inventory sales and reservation if completing the repair fails', function (): void {
    $this->partialMock(DeviceStatusService::class, function ($mock): void {
        $mock->shouldReceive('sell')->once()->andThrow(ValidationException::withMessages(['sale' => 'Sale repair failed.']));
    });
    $before = Device::query()->orderBy('id')->get()->toArray();
    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before);
    $this->assertDatabaseCount('device_status_operations', 0);
});

it('preserves cancelled historical sales when reconciling inventory sales', function (): void {
    $missing = Device::query()->where('factory_number', '021260464793')->firstOrFail();
    $oldOrder = Order::withoutEvents(fn (): Order => Order::create([
        'date' => '2026-09-10', 'warehouse_id' => $this->warehouse->id, 'status' => OrderStatusesEnum::COMPLETED,
    ]));
    $oldItem = OrderItem::withoutEvents(fn (): OrderItem => OrderItem::create([
        'order_id' => $oldOrder->id, 'item_id' => 1, 'warehouse_id' => $this->warehouse->id, 'amount' => 1, 'price' => 1180000,
    ]));
    $oldItem->devices()->attach($missing);
    $statuses = app(DeviceStatusService::class);
    $statuses->reserve($missing, $oldOrder, 'old-reserve');
    $sale = $statuses->sell($missing, $oldOrder, 'old-sale');
    $statuses->cancelSource($oldOrder);
    $oldOrder->forceFill(['deleted_at' => now()])->saveQuietly();
    $saleBefore = $sale->fresh()->getAttributes();

    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertSuccessful();
    expect($missing->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($sale->fresh()->getAttributes())->toBe($saleBefore);
});

it('refuses partial history instead of applying an incomplete snapshot again', function (): void {
    $missing = Device::query()->where('factory_number', ReconcileMa110pInventory::MISSING[0])->firstOrFail();
    app(DeviceStatusService::class)->recordInventorySale($missing, 'ma110p-inventory-2026-11-13:missing');
    $before = Device::query()->orderBy('id')->get()->toArray();
    $historyCount = DeviceStatusOperation::query()->count();

    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])
        ->expectsOutput('Partial reconciliation history found. Review it before continuing.')->assertFailed();
    expect(Device::query()->orderBy('id')->get()->toArray())->toBe($before)
        ->and(DeviceStatusOperation::query()->count())->toBe($historyCount);
});

it('does not let inventory sale reconciliation override a live sale or a non-stock status', function (bool $linkedSale): void {
    $device = $linkedSale
        ? $this->sold
        : Device::query()->where('factory_number', ReconcileMa110pInventory::MISSING[0])->firstOrFail();
    if (! $linkedSale) {
        $device->updateQuietly(['status' => DeviceStatusEnum::Reserved]);
    }
    $before = $device->getAttributes();

    expect(fn () => app(DeviceStatusService::class)->recordInventorySale($device, 'missing-test'))
        ->toThrow(ValidationException::class);
    expect($device->fresh()->getAttributes())->toBe($before);
    $this->assertDatabaseCount('device_status_operations', 0);
})->with([true, false]);

function seedRetiredMa110pStatus(): void
{
    $devices = Device::query()->whereIn('factory_number', ReconcileMa110pInventory::MISSING)->get();
    foreach ($devices as $device) {
        $operation = $device->currentStatusOperation;
        $state = $operation->after_state;
        $state['status'] = 6;
        $operation->update(['operation_type' => 'inventory_shortage', 'after_state' => $state]);
        Device::query()->whereKey($device->id)->update(['status' => 6]);
    }
}

it('previews the correction to sold without changing existing history', function (): void {
    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertSuccessful();
    seedRetiredMa110pStatus();
    $devices = Device::query()->orderBy('id')->get()->map(fn (Device $device): array => $device->getAttributes())->all();
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();

    $this->artisan('trade:confirm-ma110p-sales')
        ->expectsOutput('Mark sold: 96. No new history or accounting documents.')
        ->expectsOutput('Preview only. Use --apply to correct the existing records.')->assertSuccessful();
    expect(Device::query()->orderBy('id')->get()->map(fn (Device $device): array => $device->getAttributes())->all())->toBe($devices)
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});

it('corrects the 96 statuses and existing snapshots without adding history or accounting documents', function (): void {
    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertSuccessful();
    seedRetiredMa110pStatus();
    $historyIds = DeviceStatusOperation::query()->orderBy('id')->pluck('id')->all();
    $beforeStates = DeviceStatusOperation::query()->orderBy('id')->pluck('before_state', 'id')->all();
    $balances = WarehouseBalance::query()->get()->toArray();
    $order = $this->order->fresh()->getAttributes();
    $item = $this->item->fresh()->getAttributes();
    $originalSold = $this->sold->fresh()->getAttributes();
    $kept = Device::query()->whereIn('factory_number', ReconcileMa110pInventory::REMAINING)->orderBy('id')->get()->toArray();
    $unrelated = Device::factory()->create(['model_id' => 1, 'status' => DeviceStatusEnum::Pending]);

    $this->artisan('trade:confirm-ma110p-sales', ['--apply' => true])->assertSuccessful();

    $corrected = Device::query()->whereIn('factory_number', ReconcileMa110pInventory::MISSING)->get();
    expect($corrected->where('status', DeviceStatusEnum::Sold))->toHaveCount(96)
        ->and($corrected->whereNotNull('active_order_id'))->toHaveCount(0)
        ->and(DeviceStatusOperation::query()->orderBy('id')->pluck('id')->all())->toBe($historyIds)
        ->and(DeviceStatusOperation::query()->orderBy('id')->pluck('before_state', 'id')->all())->toBe($beforeStates)
        ->and(WarehouseBalance::query()->get()->toArray())->toBe($balances)
        ->and($this->order->fresh()->getAttributes())->toBe($order)
        ->and($this->item->fresh()->getAttributes())->toBe($item)
        ->and($this->sold->fresh()->getAttributes())->toBe($originalSold)
        ->and($unrelated->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and(Device::query()->whereIn('factory_number', ReconcileMa110pInventory::REMAINING)->orderBy('id')->get()->toArray())->toBe($kept);
    $this->assertDatabaseCount('orders', 1);
    $this->assertDatabaseCount('order_payments', 0);
    $this->assertDatabaseCount('debt_ledgers', 0);
    $this->assertDatabaseCount('order_item_devices', 1);

    $device = $corrected->first();
    expect($device->currentStatusOperation->operation_type)->toBe('adjustment')
        ->and($device->currentStatusOperation->after_state['status'])->toBe(DeviceStatusEnum::Sold->value);
    $device->updateQuietly(['status' => DeviceStatusEnum::Pending]);
    app(DeviceStatusService::class)->rebuild($device);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold);

    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])
        ->expectsOutput('This inventory snapshot was already applied. No changes made.')->assertSuccessful();
    app(DeviceStatusService::class)->confirm($device, StockConfirmation::factory()->create(), 'later-found');
    $count = DeviceStatusOperation::query()->count();
    $this->artisan('trade:confirm-ma110p-sales', ['--apply' => true])
        ->expectsOutput('These 96 sales were already confirmed. No changes made.')->assertSuccessful();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and(DeviceStatusOperation::query()->count())->toBe($count);
});

it('rejects changed inventory before correcting sold statuses', function (string $change): void {
    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertSuccessful();
    seedRetiredMa110pStatus();
    $device = Device::query()->where('factory_number', ReconcileMa110pInventory::MISSING[0])->firstOrFail();
    match ($change) {
        'status' => $device->updateQuietly(['status' => DeviceStatusEnum::InStock]),
        'identity' => $device->updateQuietly(['barcode' => 'changed']),
        'history cancelled' => $device->currentStatusOperation->update(['cancelled_at' => now()]),
        'active sale' => $this->item->devices()->attach($device),
    };
    $devices = Device::query()->orderBy('id')->get()->map(fn (Device $device): array => $device->getAttributes())->all();
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();

    $this->artisan('trade:confirm-ma110p-sales', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->map(fn (Device $device): array => $device->getAttributes())->all())->toBe($devices)
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
})->with(['status', 'identity', 'history cancelled', 'active sale']);

it('rolls back both status and existing history corrections if a write fails', function (): void {
    $this->artisan('trade:reconcile-ma110p-inventory', ['--apply' => true])->assertSuccessful();
    seedRetiredMa110pStatus();
    $lastId = Device::query()->whereIn('factory_number', ReconcileMa110pInventory::MISSING)->max('id');
    DeviceStatusOperation::updating(function (DeviceStatusOperation $operation) use ($lastId): void {
        if ($operation->device_id === $lastId) {
            throw ValidationException::withMessages(['inventory' => 'History update failed.']);
        }
    });
    $devices = Device::query()->orderBy('id')->get()->map(fn (Device $device): array => $device->getAttributes())->all();
    $history = DeviceStatusOperation::query()->orderBy('id')->get()->toArray();

    $this->artisan('trade:confirm-ma110p-sales', ['--apply' => true])->assertFailed();
    expect(Device::query()->orderBy('id')->get()->map(fn (Device $device): array => $device->getAttributes())->all())->toBe($devices)
        ->and(DeviceStatusOperation::query()->orderBy('id')->get()->toArray())->toBe($history);
});
