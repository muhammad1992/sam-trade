<?php

use Illuminate\Support\Facades\Event;
use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;

require_once __DIR__.'/Helpers.php';

function receiptGood(int $modelId = 1, array $attributes = []): Good
{
    mobileCurrency();
    $good = new Good(array_merge(['name' => 'Товар '.$modelId, 'status' => true, 'cost' => 1000, 'price' => 2000], $attributes));
    $good->id = $modelId;
    $good->save();

    return $good;
}

beforeEach(function () {
    Sanctum::actingAs(mobileUser('storekeeper'));
});

it('saves a receipt with a package and marks devices in-stock', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'amount' => 2, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['021250010125', '021250010126']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 2)
        ->assertJsonPath('data.package_count', 1);

    $this->assertDatabaseHas('devices', [
        'barcode' => '021250010125',
        'status' => DeviceStatusEnum::InStock->value,
    ]);
    $this->assertDatabaseHas('device_packages', ['barcode' => 'C13A01610006827']);
    $this->assertDatabaseHas('receipts', ['item_id' => $good->id, 'warehouse_id' => $warehouse->id, 'amount' => 2]);

    $package = DevicePackage::where('barcode', 'C13A01610006827')->first();
    expect(Device::where('barcode', '021250010125')->first()->device_package_id)->toBe($package->id);
});

it('saves a loose receipt without a package', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'amount' => 1, 'barcodes' => ['021250020001']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 1)
        ->assertJsonPath('data.package_count', 0);

    expect(Device::where('barcode', '021250020001')->first()->device_package_id)->toBeNull();
});

it('links a box to one model and leaves loose devices unboxed in the same receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $boxed = receiptGood(1, ['name' => '1 фазный МА110Р']);
    $loose = receiptGood(11, ['name' => '3 фазный МА309Р']);

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $boxed->id, 'amount' => 2, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['021250010125', '021250010126']],
            ['item_id' => $loose->id, 'amount' => 1, 'barcodes' => ['023250020001']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 3)
        ->assertJsonPath('data.package_count', 1);

    $package = DevicePackage::where('barcode', 'C13A01610006827')->first();
    expect((int) $package->model_id)->toBe($boxed->id);

    // Boxed devices belong to the box; loose one stays unboxed (not in the box).
    expect(Device::where('barcode', '021250010125')->first()->device_package_id)->toBe($package->id);
    expect(Device::where('barcode', '023250020001')->first()->device_package_id)->toBeNull();
});

it('rejects a package barcode used for more than one model', function () {
    $warehouse = Warehouse::factory()->create();
    $goodA = receiptGood();
    $goodB = receiptGood(11);

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $goodA->id, 'amount' => 1, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['021250010125']],
            ['item_id' => $goodB->id, 'amount' => 1, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['021250020001']],
        ],
    ])->assertStatus(422);

    expect(DevicePackage::count())->toBe(0);
});

it('receives devices from every prior status through the status service', function (DeviceStatusEnum $status) {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();
    $device = mobileStockDevice($good->id, '021250010125', $status);

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'amount' => 5, 'barcodes' => [$device->barcode]]],
    ])->assertCreated();

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and(Receipt::query()->sole()->amount)->toBe(5)
        ->and(DeviceStatusOperation::query()->where('operation_type', 'receipt')->count())->toBe(1);

    RecalculateDeviceStatuses::run([$device->id]);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
})->with(DeviceStatusEnum::cases());

it('allows re-receiving a previously sold device (re-stock)', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();
    mobileStockDevice($good->id, '021250010125', DeviceStatusEnum::Sold);

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'amount' => 1, 'barcodes' => ['021250010125']],
        ],
    ])->assertCreated();

    $this->assertDatabaseHas('devices', [
        'barcode' => '021250010125',
        'status' => DeviceStatusEnum::InStock->value,
    ]);
});

it('merges rows with the same item into one receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'amount' => 2, 'barcodes' => ['021250010125', '021250010126']],
            ['item_id' => $good->id, 'amount' => 1, 'barcodes' => ['021250010127']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 3);

    // Bir xil item_id -> bitta receipt, barcha qurilmalar o'shanga bog'lanadi.
    expect(Receipt::where('item_id', $good->id)->count())->toBe(1);

    $receipt = Receipt::where('item_id', $good->id)->first();
    expect((int) $receipt->amount)->toBe(3)
        ->and($receipt->devices()->count())->toBe(3);
});

it('requires a warehouse and at least one row', function () {
    $this->postJson('/api/mobile/v1/receipt', ['rows' => []])
        ->assertStatus(422);
});

it('rejects more serials than the explicit quantity without persisting a receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => ['021250000201', '021250000202']]],
    ])->assertUnprocessable()->assertJsonValidationErrors('rows.0.amount');

    expect(Receipt::query()->count())->toBe(0)
        ->and(Device::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0);
});

it('requires quantity independently of serial numbers', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'barcodes' => ['021250000201']]],
    ])->assertUnprocessable()->assertJsonValidationErrors('rows.0.amount');

    expect(Receipt::query()->count())->toBe(0);
});

it('rolls back the whole receipt when a new serial cannot resolve its model', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'amount' => 2, 'barcodes' => ['021250000201', 'unknown-serial']]],
    ])->assertUnprocessable();

    expect(Receipt::query()->count())->toBe(0)
        ->and(Device::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0);
});

it('keeps a device already linked to the receipt without duplicating the pivot row', function () {
    $warehouse = Warehouse::factory()->create();
    $good = receiptGood();
    $device = mobileStockDevice($good->id, '021250010127');
    // A replayed receiveBatch returns devices whose pivot rows already exist.
    Event::listen('eloquent.created: '.Receipt::class, fn (Receipt $receipt) => $receipt->devices()->attach($device->id));

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]]],
    ])->assertCreated()->assertJsonPath('data.device_count', 1);

    $this->assertDatabaseCount('receipts', 1);
    $this->assertDatabaseCount('receipt_devices', 1);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and(DeviceStatusOperation::query()->where('operation_type', 'receipt')->count())->toBe(1);
});
