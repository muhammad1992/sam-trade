<?php

use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Livewire\OrderBarcodeApp;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\DeviceStatusService;

beforeEach(function () {
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        $currency = new Currency(['name' => $code, 'code' => $code]);
        $currency->id = $id;
        $currency->save();
    }

    Filament::setCurrentPanel('trade');
});

function barcodeRegroupGood(string $name, float $price, int $currencyId): Good
{
    return Good::create([
        'name' => $name,
        'sort_order' => 0,
        'cost' => 1000,
        'price' => $price,
        'currency_id' => $currencyId,
        'status' => true,
    ]);
}

it('keeps an existing device model and moves it to the matching order item', function () {
    $warehouse = Warehouse::factory()->create();
    $requestedGood = barcodeRegroupGood('Стандартный счётчик', 3000, Currency::UZS_ID);
    $actualGood = barcodeRegroupGood('Модифицированный счётчик', 10, Currency::USD_ID);
    CurrencyRate::create([
        'currency_id' => Currency::USD_ID,
        'date' => '2026-09-06',
        'rate' => 12000,
    ]);
    $device = Device::create([
        'barcode' => '021259110401',
        'factory_number' => '021259110401',
        'model_id' => $actualGood->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    $notificationTitle = 'Устройства перенесены: 021259110401 (Стандартный счётчик → Модифицированный счётчик)';

    Livewire::test(OrderBarcodeApp::class)
        ->call('save', [
            'order_id' => null,
            'date' => '2026-09-06',
            'customer_id' => null,
            'warehouse_id' => $warehouse->id,
            'currency_id' => Currency::UZS_ID,
            'status' => OrderStatusesEnum::NEW->value,
            'discount' => 0,
            'items' => [[
                'item_id' => $requestedGood->id,
                'amount' => 2,
                'price' => 3000,
                'warehouse_id' => $warehouse->id,
                'barcodes' => $device->barcode,
            ]],
            'payments' => [],
            'changes' => [],
        ])
        ->assertReturned(fn (array $result): bool => $result['success'] === true)
        ->assertNotified($notificationTitle);

    $order = Order::query()->with('items.devices')->sole();
    $requestedItem = $order->items->firstWhere('item_id', $requestedGood->id);
    $actualItem = $order->items->firstWhere('item_id', $actualGood->id);

    expect($device->fresh()->model_id)->toBe($actualGood->id)
        ->and((float) $requestedItem->amount)->toBe(1.0)
        ->and((float) $requestedItem->price)->toBe(3000.0)
        ->and($requestedItem->devices)->toBeEmpty()
        ->and((float) $actualItem->amount)->toBe(1.0)
        ->and((float) $actualItem->price)->toBe(120000.0)
        ->and($actualItem->devices->modelKeys())->toBe([$device->id]);
});

it('moves an existing device into an already supplied matching item', function () {
    $warehouse = Warehouse::factory()->create();
    $requestedGood = barcodeRegroupGood('Стандартный счётчик', 3000, Currency::UZS_ID);
    $actualGood = barcodeRegroupGood('Модифицированный счётчик', 7000, Currency::UZS_ID);
    $device = Device::create([
        'barcode' => '021259110402',
        'factory_number' => '021259110402',
        'model_id' => $actualGood->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    Livewire::test(OrderBarcodeApp::class)
        ->call('save', [
            'order_id' => null,
            'date' => '2026-09-06',
            'customer_id' => null,
            'warehouse_id' => $warehouse->id,
            'currency_id' => Currency::UZS_ID,
            'status' => OrderStatusesEnum::NEW->value,
            'discount' => 0,
            'items' => [
                [
                    'item_id' => $requestedGood->id,
                    'amount' => 1,
                    'price' => 3000,
                    'warehouse_id' => $warehouse->id,
                    'barcodes' => $device->barcode,
                ],
                [
                    'item_id' => $actualGood->id,
                    'amount' => 2,
                    'price' => 5500,
                    'warehouse_id' => $warehouse->id,
                    'barcodes' => '',
                ],
            ],
            'payments' => [],
            'changes' => [],
        ])
        ->assertReturned(fn (array $result): bool => $result['success'] === true);

    $order = Order::query()->with('items.devices')->sole();
    $requestedItem = $order->items->firstWhere('item_id', $requestedGood->id);
    $actualItem = $order->items->firstWhere('item_id', $actualGood->id);

    expect($order->items)->toHaveCount(2)
        ->and((float) $requestedItem->amount)->toBe(0.0)
        ->and((float) $actualItem->amount)->toBe(3.0)
        ->and((float) $actualItem->price)->toBe(5500.0)
        ->and($actualItem->devices->modelKeys())->toBe([$device->id])
        ->and($device->fresh()->model_id)->toBe($actualGood->id);
});

it('rejects an unknown barcode without creating a device or order', function () {
    $warehouse = Warehouse::factory()->create();
    $good = barcodeRegroupGood('Новый счётчик', 3000, Currency::UZS_ID);

    Livewire::test(OrderBarcodeApp::class)
        ->call('save', [
            'order_id' => null,
            'date' => '2026-09-06',
            'customer_id' => null,
            'warehouse_id' => $warehouse->id,
            'currency_id' => Currency::UZS_ID,
            'status' => OrderStatusesEnum::NEW->value,
            'discount' => 0,
            'items' => [[
                'item_id' => $good->id,
                'amount' => 1,
                'price' => 3000,
                'warehouse_id' => $warehouse->id,
                'barcodes' => '021259110403',
            ]],
            'payments' => [],
            'changes' => [],
        ])
        ->assertReturned(fn (array $result): bool => $result['success'] === false);

    $this->assertDatabaseMissing('devices', ['barcode' => '021259110403']);
    expect(Order::query()->count())->toBe(0);
});

function barcodeLifecyclePayload(Good $good, Warehouse $warehouse, Device $device, ?Order $order = null): array
{
    return [
        'order_id' => $order?->id,
        'date' => '2026-09-06',
        'customer_id' => null,
        'warehouse_id' => $warehouse->id,
        'currency_id' => Currency::UZS_ID,
        'status' => $order?->status->value ?? OrderStatusesEnum::NEW->value,
        'discount' => 0,
        'items' => [['item_id' => $good->id, 'amount' => 1, 'price' => 3000, 'barcodes' => $device->barcode]],
        'payments' => [],
        'changes' => [],
    ];
}

it('rejects a device that is unavailable through the web sale path', function (DeviceStatusEnum $status) {
    $warehouse = Warehouse::factory()->create();
    $good = barcodeRegroupGood('Счётчик', 3000, Currency::UZS_ID);
    $device = Device::query()->create([
        'barcode' => '021259119201', 'factory_number' => '021259119201',
        'model_id' => $good->id, 'status' => $status,
    ]);

    Livewire::test(OrderBarcodeApp::class)
        ->call('save', barcodeLifecyclePayload($good, $warehouse, $device))
        ->assertReturned(fn (array $result): bool => $result['success'] === false);

    expect(Order::query()->count())->toBe(0)
        ->and($device->fresh()->status)->toBe($status);
})->with([
    DeviceStatusEnum::Pending, DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold,
    DeviceStatusEnum::Defective, DeviceStatusEnum::Returned,
]);

it('preserves its own reservation during an ordinary web edit and restores only current rows', function () {
    $warehouse = Warehouse::factory()->create();
    $good = barcodeRegroupGood('Счётчик', 3000, Currency::UZS_ID);
    $device = Device::query()->create([
        'barcode' => '021259119202', 'factory_number' => '021259119202',
        'model_id' => $good->id, 'status' => DeviceStatusEnum::InStock,
    ]);
    Livewire::test(OrderBarcodeApp::class)
        ->call('save', barcodeLifecyclePayload($good, $warehouse, $device))
        ->assertReturned(fn (array $result): bool => $result['success'] === true);
    $order = Order::query()->sole();
    $historyCount = $device->statusOperations()->count();
    $payload = barcodeLifecyclePayload($good, $warehouse, $device, $order);
    $payload['items'][0]['price'] = 4000;

    Livewire::test(OrderBarcodeApp::class)->call('save', $payload)
        ->assertReturned(fn (array $result): bool => $result['success'] === true);
    expect($device->statusOperations()->count())->toBe($historyCount)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved);

    $order->refresh()->delete();
    $order->restore();
    expect($order->items()->count())->toBe(1)
        ->and((float) $order->items()->sole()->price)->toBe(4000.0)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved);
});

it('does not reactivate a historical sold device during a web order edit', function () {
    $warehouse = Warehouse::factory()->create();
    $good = barcodeRegroupGood('Счётчик', 3000, Currency::UZS_ID);
    $device = Device::query()->create([
        'barcode' => '021259119203', 'factory_number' => '021259119203',
        'model_id' => $good->id, 'status' => DeviceStatusEnum::InStock,
    ]);
    $payload = barcodeLifecyclePayload($good, $warehouse, $device);
    $payload['status'] = OrderStatusesEnum::COMPLETED->value;
    Livewire::test(OrderBarcodeApp::class)->call('save', $payload)
        ->assertReturned(fn (array $result): bool => $result['success'] === true);
    $order = Order::query()->sole();
    $confirmation = StockConfirmation::factory()->create();
    app(DeviceStatusService::class)->confirm($device, $confirmation, 'after-sale');
    $historyCount = $device->statusOperations()->count();

    Livewire::test(OrderBarcodeApp::class)
        ->call('save', barcodeLifecyclePayload($good, $warehouse, $device, $order))
        ->assertReturned(fn (array $result): bool => $result['success'] === true);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->active_order_id)->toBeNull()
        ->and($device->statusOperations()->count())->toBe($historyCount);
});

it('releases a previously selected serial after a later confirmation instead of rewinding it', function () {
    $warehouse = Warehouse::factory()->create();
    $good = barcodeRegroupGood('Счётчик', 3000, Currency::UZS_ID);
    $device = Device::query()->create([
        'barcode' => '021259119204', 'factory_number' => '021259119204',
        'model_id' => $good->id, 'status' => DeviceStatusEnum::InStock,
    ]);
    $payload = barcodeLifecyclePayload($good, $warehouse, $device);
    $payload['status'] = OrderStatusesEnum::COMPLETED->value;
    Livewire::test(OrderBarcodeApp::class)->call('save', $payload)
        ->assertReturned(fn (array $result): bool => $result['success'] === true);
    $order = Order::query()->sole();
    $confirmation = StockConfirmation::factory()->create();
    app(DeviceStatusService::class)->confirm($device, $confirmation, 'after-sale');
    $payload = barcodeLifecyclePayload($good, $warehouse, $device, $order);
    $payload['items'][0]['barcodes'] = '';

    Livewire::test(OrderBarcodeApp::class)->call('save', $payload)
        ->assertReturned(fn (array $result): bool => $result['success'] === true);

    $operations = $device->statusOperations()->orderBy('id')->get();

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->active_order_id)->toBeNull()
        ->and($order->items()->sole()->devices()->pluck('devices.id')->all())->toBe([])
        ->and($operations->last()->operation_type)->toBe('release')
        ->and($confirmation->statusOperations()->whereNull('cancelled_at')->count())->toBe(1)
        ->and($operations->where('source_id', $order->id)->whereNull('cancelled_at')
            ->pluck('operation_type')->values()->all())->toBe(['release']);
});
