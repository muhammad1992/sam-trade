<?php

use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    Sanctum::actingAs(mobileUser('storekeeper'));
});

it('saves a receipt with a package and marks devices in-stock', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['023250110125', '023250110126']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 2)
        ->assertJsonPath('data.package_count', 1);

    $this->assertDatabaseHas('devices', [
        'barcode' => '023250110125',
        'status' => DeviceStatusEnum::InStock->value,
    ]);
    $this->assertDatabaseHas('device_packages', ['barcode' => 'C13A01610006827']);
    $this->assertDatabaseHas('receipts', ['item_id' => $good->id, 'warehouse_id' => $warehouse->id, 'amount' => 2]);

    $package = DevicePackage::where('barcode', 'C13A01610006827')->first();
    expect(Device::where('barcode', '023250110125')->first()->device_package_id)->toBe($package->id);
});

it('saves a loose receipt without a package', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'barcodes' => ['023250120001']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 1)
        ->assertJsonPath('data.package_count', 0);

    expect(Device::where('barcode', '023250120001')->first()->device_package_id)->toBeNull();
});

it('links a box to one model and leaves loose devices unboxed in the same receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $boxed = mobileGood(['name' => '3 фазный МА309Р']);
    $loose = mobileGood(['name' => '1 фазный МА110Р']);

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $boxed->id, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['023250110125', '023250110126']],
            ['item_id' => $loose->id, 'barcodes' => ['023250120001']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 3)
        ->assertJsonPath('data.package_count', 1);

    $package = DevicePackage::where('barcode', 'C13A01610006827')->first();
    expect((int) $package->model_id)->toBe($boxed->id);

    // Boxed devices belong to the box; loose one stays unboxed (not in the box).
    expect(Device::where('barcode', '023250110125')->first()->device_package_id)->toBe($package->id);
    expect(Device::where('barcode', '023250120001')->first()->device_package_id)->toBeNull();
});

it('rejects a package barcode used for more than one model', function () {
    $warehouse = Warehouse::factory()->create();
    $goodA = mobileGood();
    $goodB = mobileGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $goodA->id, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['023250110125']],
            ['item_id' => $goodB->id, 'package_barcode' => 'C13A01610006827', 'barcodes' => ['023250120001']],
        ],
    ])->assertStatus(422);

    expect(DevicePackage::count())->toBe(0);
});

it('rejects re-receiving a device already in stock', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    mobileStockDevice($good->id, '023250110125'); // allaqachon skladda

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125']],
        ],
    ])
        ->assertStatus(422)
        ->assertJsonPath('code', 'STOCK_CONFLICT')
        ->assertJsonPath('conflicts.0.barcode', '023250110125')
        ->assertJsonPath('conflicts.0.reason', 'already_in_stock');

    expect(Device::where('barcode', '023250110125')->count())->toBe(1);
});

it('allows re-receiving a previously sold device (re-stock)', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    mobileStockDevice($good->id, '023250110125', DeviceStatusEnum::Sold);

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125']],
        ],
    ])->assertCreated();

    $this->assertDatabaseHas('devices', [
        'barcode' => '023250110125',
        'status' => DeviceStatusEnum::InStock->value,
    ]);
});

it('merges rows with the same item into one receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125', '023250110126']],
            ['item_id' => $good->id, 'barcodes' => ['023250110127']],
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
