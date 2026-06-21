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

it('keeps sold devices in stock (does not mark them sold)', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125']],
        ],
    ])->assertCreated();

    // MUHIM: qoralama qurilmani sotmaydi — InStock qoladi
    $this->assertDatabaseHas('devices', [
        'barcode' => '023250110125',
        'status' => DeviceStatusEnum::InStock->value,
    ]);
    $this->assertDatabaseMissing('devices', [
        'barcode' => '023250110125',
        'status' => DeviceStatusEnum::Sold->value,
    ]);
});

it('allows an order draft without a customer', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'barcodes' => ['023250120001']],
        ],
    ])->assertCreated();

    expect(Order::first()->customer_id)->toBeNull();
});

it('requires a warehouse and at least one item', function () {
    $this->postJson('/api/mobile/v1/order', ['items' => []])
        ->assertStatus(422);
});

it('auto-fills item price from the catalog (UZS good)', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood(['price' => 5000, 'currency_id' => Currency::UZS_ID]);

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

    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [
            ['item_id' => $good->id, 'amount' => 1, 'barcodes' => ['023250110127']],
        ],
    ])->assertCreated();

    $order = Order::with('items')->first();
    expect((float) $order->items->first()->price)->toBe(120000.0); // 10 USD × 12000
});
