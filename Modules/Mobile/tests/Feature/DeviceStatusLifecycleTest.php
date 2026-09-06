<?php

use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\DeviceStatusService;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    mobileCurrency();
    Sanctum::actingAs(mobileUser('director'));
});

/**
 * To'liq lifecycle: приход → sotuv draft → web yakunlash → o'chirish.
 * Qurilma statusi har bosqichda buyurtma statusiga qarab qayta hisoblanadi.
 */
it('moves a device through receipt -> reserved -> sold -> released', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $barcode = '023250110125';

    mobileStockDevice($good->id, $barcode, DeviceStatusEnum::Pending);

    // 1) ПРИХОД -> InStock
    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$barcode]]],
    ])->assertCreated();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::InStock->value]);

    // 2) Mobil sotuv draft (PROCESSING) -> Reserved
    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'barcodes' => [$barcode]]],
    ])->assertCreated();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::Reserved->value]);

    // 3) Web buyurtmani yakunlaydi (COMPLETED) -> Sold (OrderObserver orqali)
    $order = Order::first();
    $order->update(['status' => OrderStatusesEnum::COMPLETED]);

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::Sold->value]);

    // 4) Buyurtma o'chirildi -> qurilma bo'shaydi, приходда borligi uchun InStock
    $order->delete();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::InStock->value]);
});

it('exposes the active sale order (customer + date) for a linked device', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $customer = Customer::create(['name' => 'ООО СветТехно']);
    $barcode = '023250110130';
    mobileStockDevice($good->id, $barcode);

    $this->postJson('/api/mobile/v1/order', [
        'customer_id' => $customer->id,
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'barcodes' => [$barcode]]],
    ])->assertCreated();

    $device = Device::where('barcode', $barcode)->first();
    $order = Order::first();

    $saleOrder = $device->saleOrder();
    expect($saleOrder)->not->toBeNull()
        ->and($saleOrder->id)->toBe($order->id)
        ->and($saleOrder->customer?->name)->toBe('ООО СветТехно');

    // Buyurtma o'chirilsa, qurilma bo'shaydi -> aktiv sotuv yo'q.
    $order->delete();
    expect($device->fresh()->saleOrder())->toBeNull();
});

it('does not override a manually Defective device on recalc', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $barcode = '023250110126';
    mobileStockDevice($good->id, $barcode, DeviceStatusEnum::Pending);

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$barcode]]],
    ])->assertCreated();

    // Qo'lda Брак qilamiz
    $device = Device::query()->where('barcode', $barcode)->firstOrFail();
    app(DeviceStatusService::class)->adjust($device, DeviceStatusEnum::Defective, $device, 'test-defective');

    // Recalc (boshqa qurilma приходi) Defective'ga tegmasligi kerak
    RecalculateDeviceStatuses::run();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::Defective->value]);
});

it('restores a deleted order as a new reservation and retains the sale history', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $device = mobileStockDevice($good->id, '023250119011');
    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]]],
    ])->assertCreated();
    $order = Order::query()->sole();
    $order->update(['status' => OrderStatusesEnum::COMPLETED]);
    $order->delete();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);

    $order->restore();

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($device->fresh()->active_order_id)->toBe($order->id)
        ->and($order->items()->count())->toBe(1)
        ->and($device->statusOperations()->where('operation_type', 'sale')->count())->toBe(2);
});

it('blocks cancelling an order after a confirmation that preserved its reservation', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $device = mobileStockDevice($good->id, '023250119012');
    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]]],
    ])->assertCreated();
    $order = Order::query()->sole();
    $confirmation = StockConfirmation::factory()->create();
    app(DeviceStatusService::class)->confirm($device, $confirmation, 'later-confirmation');

    expect(fn () => $order->delete())->toThrow(ValidationException::class);
    expect($order->fresh()->trashed())->toBeFalse()
        ->and($order->items()->count())->toBe(1)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved);

    app(DeviceStatusService::class)->cancelSource($confirmation);
    $order->delete();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('does not let an old order completion reactivate a reservation superseded by receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $device = mobileStockDevice($good->id, '023250119013');
    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]]],
    ])->assertCreated();
    $order = Order::query()->sole();
    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]]],
    ])->assertCreated();

    $order->update(['status' => OrderStatusesEnum::COMPLETED]);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->active_order_id)->toBeNull();
    $this->assertDatabaseHas('order_item_devices', ['device_id' => $device->id]);
});

it('cancels and restores a directly removed order item through the status service', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $device = mobileStockDevice($good->id, '023250119014');
    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]]],
    ])->assertCreated();
    $order = Order::query()->sole();
    $item = $order->items()->sole();
    $item->delete();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);

    $item->restore();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved)
        ->and($device->fresh()->active_order_id)->toBe($order->id);
});

it('allows undoing completion before an intervening confirmation and then undoing the order', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $device = mobileStockDevice($good->id, '023260888881');
    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]]],
    ])->assertCreated();
    $order = Order::first();
    $confirmation = StockConfirmation::factory()->create();
    $statuses = app(DeviceStatusService::class);
    $statuses->confirm($device, $confirmation, 'scan');
    $order->update(['status' => OrderStatusesEnum::COMPLETED]);
    expect(fn () => $order->delete())->toThrow(ValidationException::class);
    $order->refresh()->update(['status' => OrderStatusesEnum::PROCESSING]);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved);
    $statuses->cancelSource($confirmation);
    $order->delete();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});
