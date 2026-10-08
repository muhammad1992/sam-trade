<?php

use App\Models\User;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\DeviceHistoryService;
use Modules\Trade\Services\DeviceStatusService;

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

beforeEach(function (): void {
    mobileCurrency();
    $this->actor = User::factory()->create(['name' => 'Оператор истории']);
    $this->actingAs($this->actor);
    $this->device = Device::factory()->create();
    $this->history = app(DeviceHistoryService::class);
    $this->statuses = app(DeviceStatusService::class);
});

function historyReceipt(Device $device, string $date = '2026-09-01'): Receipt
{
    return Receipt::withoutEvents(fn (): Receipt => Receipt::factory()->create([
        'warehouse_id' => Warehouse::factory()->create()->id,
        'item_id' => $device->model_id,
        'date' => $date,
    ]));
}

function historyOrder(): Order
{
    return Order::withoutEvents(fn (): Order => Order::create([
        'date' => '2026-09-02',
        'warehouse_id' => Warehouse::factory()->create()->id,
        'status' => OrderStatusesEnum::COMPLETED,
    ]));
}

it('combines the receipt reservation sale and return operations without duplicating pivots', function (): void {
    $receipt = historyReceipt($this->device);
    $receipt->devices()->attach($this->device);
    $this->statuses->receive($this->device, $receipt, 'receipt');
    $order = historyOrder();
    $item = OrderItem::withoutEvents(fn (): OrderItem => $order->items()->create([
        'item_id' => $this->device->model_id, 'warehouse_id' => $order->warehouse_id, 'amount' => 1, 'price' => 100,
    ]));
    $item->devices()->attach($this->device);
    $this->statuses->reserve($this->device, $order, 'reserve');
    $this->statuses->sell($this->device, $order, 'sale');
    $return = DeviceReturn::withoutEvents(fn (): DeviceReturn => DeviceReturn::create([
        'date' => '2026-09-03', 'returner_name' => 'Покупатель', 'is_resellable' => true,
    ]));
    $return->devices()->attach($this->device);
    $this->statuses->returnDevice($this->device, $return, 'return');

    $rows = $this->history->timeline($this->device->fresh());
    expect($rows->pluck('label')->all())->toBe(['Возврат', 'Продажа', 'Резерв', 'Приход', 'Начальное состояние (перенос истории)'])
        ->and($rows->where('is_legacy', true))->toHaveCount(0)
        ->and($rows->first()['actor_name'])->toBe($this->actor->name)
        ->and($rows->first()['status_from'])->toBe(DeviceStatusEnum::Sold)
        ->and($rows->first()['status_to'])->toBe(DeviceStatusEnum::InStock)
        ->and($rows->first()['source']->is($return))->toBeTrue()
        ->and($this->history->currentSale($this->device->fresh()))->toBeNull()
        ->and($this->history->latestReceipt($this->device->fresh())['actor_name'])->toBe($this->actor->name);
});

it('retains legacy links including soft deleted orders and uses document dates for empty pivot dates', function (): void {
    $receipt = historyReceipt($this->device);
    $receipt->devices()->attach($this->device);
    $receipt->devices()->updateExistingPivot($this->device->id, ['created_at' => null]);
    $order = historyOrder();
    $item = OrderItem::withoutEvents(fn (): OrderItem => $order->items()->create([
        'item_id' => $this->device->model_id, 'warehouse_id' => $order->warehouse_id, 'amount' => 1, 'price' => 100,
    ]));
    $item->devices()->attach($this->device);
    $item->devices()->updateExistingPivot($this->device->id, ['created_at' => null]);
    $item->forceFill(['deleted_at' => now()])->saveQuietly();
    $order->forceFill(['deleted_at' => now()])->saveQuietly();
    $this->device->forceFill(['active_order_id' => $order->id])->save();

    $rows = $this->history->timeline($this->device->fresh());
    expect($rows)->toHaveCount(2)
        ->and($rows->pluck('is_legacy')->all())->toBe([true, true])
        ->and($rows->pluck('actor_name')->all())->toBe([null, null])
        ->and($rows->first()['source_deleted'])->toBeTrue()
        ->and($rows->first()['at']->toDateString())->toBe('2026-09-02')
        ->and($rows->first()['status_from'])->toBeNull()
        ->and($this->history->currentSale($this->device->fresh())['actor_name'])->toBeNull()
        ->and($this->history->latestReceipt($this->device->fresh())['actor_name'])->toBeNull();
});

it('keeps cancellations and their actors without resurrecting a cancelled receipt through its pivot', function (): void {
    $receipt = historyReceipt($this->device);
    $receipt->devices()->attach($this->device);
    $this->statuses->receive($this->device, $receipt, 'receipt');
    $canceller = User::factory()->create(['name' => 'Отменивший']);
    $this->actingAs($canceller);
    $this->statuses->cancelSource($receipt, reason: 'Ошибка сканирования');
    $receipt->forceFill(['deleted_at' => now()])->saveQuietly();

    $row = $this->history->timeline($this->device->fresh())->firstWhere('type', 'receipt');
    expect($row['cancelled_at'])->not->toBeNull()
        ->and($row['cancelled_by_name'])->toBe($canceller->name)
        ->and($row['cancellation_reason'])->toBe('Ошибка сканирования')
        ->and($row['source_deleted'])->toBeTrue()
        ->and($row['actor_name'])->toBe($this->actor->name)
        ->and($this->history->timeline($this->device->fresh())->where('type', 'receipt'))->toHaveCount(1)
        ->and($this->history->latestReceipt($this->device->fresh()))->toBeNull();
});

it('prefers the current sale actor over reservations and never uses an old order', function (): void {
    $this->device->update(['status' => DeviceStatusEnum::InStock]);
    $order = historyOrder();
    $this->statuses->reserve($this->device, $order, 'reserve');
    expect($this->history->currentSale($this->device->fresh())['actor_name'])->toBe($this->actor->name);
    $seller = User::factory()->create(['name' => 'Продавец']);
    $this->actingAs($seller);
    $this->statuses->sell($this->device, $order, 'sale');
    $sale = $this->history->currentSale($this->device->fresh());
    expect($sale['source']->is($order))->toBeTrue()
        ->and($sale['actor_name'])->toBe($seller->name)
        ->and($sale['at'])->not->toBeNull();
    $this->device->forceFill(['active_order_id' => null])->save();
    expect($this->history->currentSale($this->device->fresh()))->toBeNull();
});

it('describes module changes in operation and legacy rows with the original goods and creator', function (bool $hasOperation): void {
    $newGood = GoodFactory::new()->create(['name' => 'Новый товар']);
    $replacement = ModuleReplacement::withoutEvents(fn (): ModuleReplacement => ModuleReplacement::create([
        'date' => '2026-09-04', 'warehouse_id' => Warehouse::factory()->create()->id,
        'new_module' => ModuleTypeEnum::RF, 'created_by' => $this->actor->id,
    ]));
    $replacement->devices()->create([
        'device_id' => $this->device->id, 'from_model_id' => $this->device->model_id, 'to_model_id' => $newGood->id,
    ]);
    $originalName = $this->device->model->name;
    if ($hasOperation) {
        $this->statuses->recordPlacement($this->device, $replacement, 'replacement', null, $newGood->id);
    }
    $row = $this->history->timeline($this->device->fresh())->firstWhere('label', 'Замена модуля');
    expect($row['details'])->toBe($originalName.' → Новый товар')
        ->and($row['actor_name'])->toBe($this->actor->name)
        ->and($row['is_legacy'])->toBe(! $hasOperation)
        ->and($this->history->timeline($this->device->fresh())->where('label', 'Замена модуля'))->toHaveCount(1);
})->with([true, false]);

it('sorts operations at the same time by descending id and describes placement snapshots', function (): void {
    $package = DevicePackage::create(['barcode' => 'C-HISTORY', 'model_id' => $this->device->model_id]);
    $time = now()->startOfSecond();
    foreach (['adjustment', 'placement'] as $type) {
        DeviceStatusOperation::factory()->create([
            'device_id' => $this->device->id, 'operation_type' => $type, 'created_at' => $time,
            'before_state' => ['status' => 0, 'device_package_id' => null],
            'after_state' => ['status' => 1, 'device_package_id' => $package->id],
        ]);
    }
    $rows = $this->history->timeline($this->device->fresh());
    expect($rows->pluck('type')->all())->toBe(['placement', 'adjustment'])
        ->and($rows->first()['details'])->toContain('Без коробки → C-HISTORY');
});
