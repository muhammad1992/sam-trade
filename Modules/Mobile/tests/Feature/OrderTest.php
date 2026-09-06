<?php

use Laravel\Sanctum\Sanctum;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\CurrencyRate;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Order;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    mobileCurrency();
    Sanctum::actingAs(mobileUser('director'));
});

it('creates an order draft in processing status', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $customer = Customer::create(['name' => 'ООО СветТехно']);
    mobileStockDevice($good->id, '023250110125');
    mobileStockDevice($good->id, '023250110126');

    $this->postJson('/api/mobile/v1/order', [
        'customer_id' => $customer->id,
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125', '023250110126']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 2)
        ->assertJsonPath('data.item_count', 1);

    $order = Order::first();
    expect($order->status)->toBe(OrderStatusesEnum::PROCESSING)
        ->and((int) $order->customer_id)->toBe($customer->id);

    $this->assertDatabaseHas('order_items', ['order_id' => $order->id, 'item_id' => $good->id]);
});

it('reserves devices in a draft order (not sold)', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    mobileStockDevice($good->id, '023250110125');

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125']],
        ],
    ])->assertCreated();

    // Draft (PROCESSING) qurilmani BAND qiladi (Reserved), lekin Sold qilmaydi.
    // Sold ga faqat webda buyurtma COMPLETED bo'lganda o'tadi.
    $this->assertDatabaseHas('devices', [
        'barcode' => '023250110125',
        'status' => DeviceStatusEnum::Reserved->value,
    ]);
    $this->assertDatabaseMissing('devices', [
        'barcode' => '023250110125',
        'status' => DeviceStatusEnum::Sold->value,
    ]);
});

it('merges items with the same product into one order item', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    mobileStockDevice($good->id, '023250110125');
    mobileStockDevice($good->id, '023250110126');
    mobileStockDevice($good->id, '023250110127');

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125', '023250110126']],
            ['item_id' => $good->id, 'barcodes' => ['023250110127']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 3)
        ->assertJsonPath('data.item_count', 1);

    $order = Order::first();
    expect($order->items()->count())->toBe(1);

    $item = $order->items()->first();
    expect((int) $item->amount)->toBe(3)
        ->and($item->devices()->count())->toBe(3);
});

it('allows an order draft without a customer', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    mobileStockDevice($good->id, '023250120001');

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250120001']],
        ],
    ])->assertCreated();

    expect(Order::first()->customer_id)->toBeNull();
});

it('rejects selling a device that is already sold', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    mobileStockDevice($good->id, '023250110125', DeviceStatusEnum::Sold);

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125']],
        ],
    ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'STOCK_CONFLICT')
        ->assertJsonPath('conflicts.0.barcode', '023250110125')
        ->assertJsonPath('conflicts.0.reason', 'sold');

    expect(Order::count())->toBe(0);
});

it('rejects selling a reserved device', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    mobileStockDevice($good->id, '023250110125', DeviceStatusEnum::Reserved);

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125']],
        ],
    ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'STOCK_CONFLICT')
        ->assertJsonPath('conflicts.0.reason', 'reserved');

    expect(Order::count())->toBe(0);
});

it('rejects selling a device that is not in stock', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023259999999']],
        ],
    ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'STOCK_CONFLICT')
        ->assertJsonPath('conflicts.0.reason', 'not_in_stock');

    expect(Order::count())->toBe(0);
});

it('requires a warehouse and at least one item', function () {
    $this->postJson('/api/mobile/v1/order', ['items' => []])
        ->assertStatus(422);
});

it('auto-fills item price from the catalog (UZS good)', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood(['price' => 5000, 'currency_id' => Currency::UZS_ID]);
    mobileStockDevice($good->id, '023250110125');
    mobileStockDevice($good->id, '023250110126');

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'amount' => 2, 'barcodes' => ['023250110125', '023250110126']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.total_amount', 10000); // 2 × 5000

    $order = Order::with('items')->first();
    expect((float) $order->items->first()->price)->toBe(5000.0);
});

it('converts a USD catalog price to the order currency (UZS)', function () {
    $warehouse = Warehouse::factory()->create();
    CurrencyRate::create([
        'currency_id' => Currency::USD_ID,
        'date' => now()->subDay()->format('Y-m-d'),
        'rate' => 12000,
    ]);
    $good = mobileGood(['price' => 10, 'currency_id' => Currency::USD_ID]);
    mobileStockDevice($good->id, '023250110127');

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'amount' => 1, 'barcodes' => ['023250110127']],
        ],
    ])->assertCreated();

    $order = Order::with('items')->first();
    expect((float) $order->items->first()->price)->toBe(120000.0); // 10 USD × 12000
});

it('groups scanned devices by their current model and keeps unscanned quantity on the requested item', function () {
    $warehouse = Warehouse::factory()->create();
    $requestedGood = mobileGood([
        'name' => 'Стандартный счётчик',
        'price' => 3000,
        'currency_id' => Currency::UZS_ID,
    ]);
    $actualGood = mobileGood([
        'name' => 'Модифицированный счётчик',
        'price' => 7000,
        'currency_id' => Currency::UZS_ID,
    ]);
    $device = mobileStockDevice($actualGood->id, '021259110301');

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [[
            'item_id' => $requestedGood->id,
            'amount' => 2,
            'barcodes' => [$device->barcode],
        ]],
    ])
        ->assertCreated()
        ->assertJsonPath('data.item_count', 2)
        ->assertJsonPath('data.device_count', 1)
        ->assertJsonPath('data.total_amount', 10000)
        ->assertJsonPath('data.regrouped', [[
            'barcode' => $device->barcode,
            'from_item_id' => $requestedGood->id,
            'to_item_id' => $actualGood->id,
        ]]);

    $order = Order::query()->with('items.devices')->sole();
    $requestedItem = $order->items->firstWhere('item_id', $requestedGood->id);
    $actualItem = $order->items->firstWhere('item_id', $actualGood->id);

    expect((float) $requestedItem->amount)->toBe(1.0)
        ->and((float) $requestedItem->price)->toBe(3000.0)
        ->and($requestedItem->devices)->toBeEmpty()
        ->and((float) $actualItem->amount)->toBe(1.0)
        ->and((float) $actualItem->price)->toBe(7000.0)
        ->and($actualItem->devices->modelKeys())->toBe([$device->id])
        ->and($device->fresh()->model_id)->toBe($actualGood->id);
});

it('rejects more factory numbers than the declared order amount without reserving devices', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $first = mobileStockDevice($good->id, '023250119001');
    $second = mobileStockDevice($good->id, '023250119002');

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$first->barcode, $second->barcode]]],
    ])->assertUnprocessable()->assertJsonValidationErrors('items');

    expect(Order::query()->count())->toBe(0)
        ->and($first->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($second->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});
