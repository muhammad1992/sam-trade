<?php

use Laravel\Sanctum\Sanctum;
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
        'package_barcode' => 'C13A01610006827',
        'rows' => [
            ['item_id' => $good->id, 'barcodes' => ['023250110125', '023250110126']],
        ],
    ])
        ->assertCreated()
        ->assertJsonPath('data.device_count', 2)
        ->assertJsonPath('data.package', true);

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
        ->assertJsonPath('data.package', false);

    expect(Device::where('barcode', '023250120001')->first()->device_package_id)->toBeNull();
});

it('requires a warehouse and at least one row', function () {
    $this->postJson('/api/mobile/v1/receipt', ['rows' => []])
        ->assertStatus(422);
});
