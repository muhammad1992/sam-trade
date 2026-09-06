<?php

use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\ModuleReplacement;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    Sanctum::actingAs(mobileUser());
});

function mobileReplacementGood(int $id, string $name, int $unitsPerPackage): Good
{
    mobileCurrency();

    $good = new Good([
        'name' => $name,
        'sort_order' => $id,
        'units_per_package' => $unitsPerPackage,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);
    $good->id = $id;
    $good->save();

    return $good;
}

/**
 * @param  list<string>  $barcodes
 * @return array{package: ?DevicePackage, devices: list<Device>}
 */
function mobileReplacementStock(
    Warehouse $warehouse,
    Good $good,
    array $barcodes,
    string $date = '2026-09-05',
    ?string $packageBarcode = null,
): array {
    $package = $packageBarcode === null
        ? null
        : DevicePackage::create([
            'model_id' => $good->id,
            'barcode' => $packageBarcode,
        ]);
    $receipt = Receipt::create([
        'date' => $date,
        'warehouse_id' => $warehouse->id,
        'item_id' => $good->id,
        'amount' => count($barcodes),
        'cost' => null,
    ]);
    $devices = [];

    foreach ($barcodes as $barcode) {
        $device = Device::create([
            'barcode' => $barcode,
            'factory_number' => $barcode,
            'model_id' => $good->id,
            'device_package_id' => $package?->id,
            'status' => DeviceStatusEnum::InStock,
        ]);
        $receipt->devices()->attach($device->id);
        $devices[] = $device;
    }

    return ['package' => $package, 'devices' => $devices];
}

it('scans a package for module replacement', function () {
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $package = DevicePackage::create([
        'model_id' => $fromGood->id,
        'barcode' => 'C13A0161000682',
    ]);

    foreach ([
        '021259110125' => DeviceStatusEnum::InStock,
        '021259110126' => DeviceStatusEnum::Sold,
    ] as $barcode => $status) {
        Device::create([
            'barcode' => $barcode,
            'factory_number' => $barcode,
            'model_id' => $fromGood->id,
            'device_package_id' => $package->id,
            'status' => $status,
        ]);
    }

    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'barcode' => $package->barcode,
        'new_module' => 'PLC',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.found', true)
        ->assertJsonPath('data.isPackage', true)
        ->assertJsonPath('data.barcode', $package->barcode)
        ->assertJsonPath('data.from_item_id', $fromGood->id)
        ->assertJsonPath('data.from_item_name', $fromGood->name)
        ->assertJsonPath('data.to_item_id', $toGood->id)
        ->assertJsonPath('data.to_item_name', $toGood->name)
        ->assertJsonPath('data.new_module', 'PLC')
        ->assertJsonPath('data.units_per_package', 10)
        ->assertJsonPath('data.in_stock', 1)
        ->assertJsonPath('data.sold', 1)
        ->assertJsonPath('data.reserved', 0)
        ->assertJsonPath('data.can_replace', true)
        ->assertJsonPath('data.reason', null)
        ->assertJsonCount(2, 'data.devices');
});

it('expands a boxed device scan to its package', function () {
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $package = DevicePackage::create([
        'model_id' => $fromGood->id,
        'barcode' => 'C13A0161000683',
    ]);
    $device = Device::create([
        'barcode' => '021259110135',
        'factory_number' => '021259110135',
        'model_id' => $fromGood->id,
        'device_package_id' => $package->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'barcode' => $device->barcode,
        'new_module' => 'PLC',
    ])
        ->assertOk()
        ->assertJsonPath('data.isPackage', true)
        ->assertJsonPath('data.barcode', $package->barcode)
        ->assertJsonPath('data.expanded_from', $device->barcode)
        ->assertJsonPath('data.can_replace', true)
        ->assertJsonCount(1, 'data.devices');
});

it('scans a loose device for module replacement', function () {
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $device = mobileStockDevice($fromGood->id, '021259110145');

    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'barcode' => $device->barcode,
        'new_module' => 'PLC',
    ])
        ->assertOk()
        ->assertJsonPath('data.found', true)
        ->assertJsonPath('data.isPackage', false)
        ->assertJsonPath('data.device_id', $device->id)
        ->assertJsonPath('data.status', DeviceStatusEnum::InStock->value)
        ->assertJsonPath('data.from_item_id', $fromGood->id)
        ->assertJsonPath('data.to_item_id', $toGood->id)
        ->assertJsonPath('data.can_replace', true)
        ->assertJsonPath('data.reason', null);
});

it('returns not found for an unknown replacement barcode', function (string $barcode, bool $isPackage) {
    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'barcode' => $barcode,
        'new_module' => 'PLC',
    ])
        ->assertOk()
        ->assertJsonPath('data.found', false)
        ->assertJsonPath('data.isPackage', $isPackage)
        ->assertJsonPath('data.barcode', $barcode);
})->with([
    'package' => ['C999999999', true],
    'device' => ['021259119999', false],
]);

it('explains why a loose device status cannot be replaced', function (DeviceStatusEnum $status, string $reason) {
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $device = mobileStockDevice($fromGood->id, '021259110155', $status);

    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'barcode' => $device->barcode,
        'new_module' => 'PLC',
    ])
        ->assertOk()
        ->assertJsonPath('data.can_replace', false)
        ->assertJsonPath('data.reason', $reason);
})->with([
    'pending' => [DeviceStatusEnum::Pending, 'not_in_stock'],
    'reserved' => [DeviceStatusEnum::Reserved, 'reserved'],
    'sold' => [DeviceStatusEnum::Sold, 'sold'],
    'defective' => [DeviceStatusEnum::Defective, 'not_in_stock'],
    'returned' => [DeviceStatusEnum::Returned, 'not_in_stock'],
]);

it('explains why a loose device model cannot be replaced', function (
    int $currentModelId,
    string $currentModelName,
    string $barcode,
    string $newModule,
    string $reason,
) {
    $currentGood = mobileReplacementGood($currentModelId, $currentModelName, 10);

    if ($currentModelId !== 41) {
        mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    }

    $device = mobileStockDevice($currentGood->id, $barcode);

    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'barcode' => $device->barcode,
        'new_module' => $newModule,
    ])
        ->assertOk()
        ->assertJsonPath('data.can_replace', false)
        ->assertJsonPath('data.reason', $reason);
})->with([
    'same module' => [41, '1-Фазный MA110U-PLC', '021259110165', 'PLC', 'same_module'],
    'unknown model' => [100, 'Неизвестный товар', '021259110166', 'PLC', 'unknown_model'],
    'no target' => [36, '1-Фазный MA110U-GPRS', '022259110167', 'PLC', 'no_target'],
]);

it('rejects a package containing a reserved device in the scan preview', function () {
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $package = DevicePackage::create([
        'model_id' => $fromGood->id,
        'barcode' => 'C13A0161000684',
    ]);

    foreach ([
        '021259110175' => DeviceStatusEnum::InStock,
        '021259110176' => DeviceStatusEnum::Reserved,
    ] as $barcode => $status) {
        Device::create([
            'barcode' => $barcode,
            'factory_number' => $barcode,
            'model_id' => $fromGood->id,
            'device_package_id' => $package->id,
            'status' => $status,
        ]);
    }

    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'barcode' => $package->barcode,
        'new_module' => 'PLC',
    ])
        ->assertOk()
        ->assertJsonPath('data.can_replace', false)
        ->assertJsonPath('data.reason', 'package_reserved')
        ->assertJsonPath('data.reserved', 1);
});

it('stores a module replacement document', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = mobileReplacementStock(
        $warehouse,
        $fromGood,
        ['021259110185', '021259110186'],
        packageBarcode: 'C13A0161000685',
    );

    $response = $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => 'PLC',
        'note' => 'Плановая замена',
        'rows' => [[
            'package_barcode' => 'C13A0161000685',
            'barcodes' => ['021259110185', '021259110186'],
        ]],
    ]);

    $response
        ->assertCreated()
        ->assertJsonPath('success', true)
        ->assertJsonPath('data.device_count', 2)
        ->assertJsonPath('data.package_count', 1)
        ->assertJsonPath('data.items.0.from_item_id', $fromGood->id)
        ->assertJsonPath('data.items.0.to_item_id', $toGood->id)
        ->assertJsonPath('data.items.0.amount', 2);

    $replacement = ModuleReplacement::query()->sole();

    expect($response->json('data.replacement_id'))->toBe($replacement->id)
        ->and($replacement->created_by)->toBe(auth()->id())
        ->and($replacement->devices)->toHaveCount(2)
        ->and($stock['package']?->fresh()->model_id)->toBe($toGood->id);

    foreach ($stock['devices'] as $device) {
        expect($device->fresh()->model_id)->toBe($toGood->id)
            ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    }
});

it('returns a replacement conflict for a partial package', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    mobileReplacementStock(
        $warehouse,
        $fromGood,
        ['021259110195', '021259110196'],
        packageBarcode: 'C13A0161000686',
    );

    $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => 'PLC',
        'rows' => [[
            'package_barcode' => 'C13A0161000686',
            'barcodes' => ['021259110195'],
        ]],
    ])
        ->assertUnprocessable()
        ->assertExactJson([
            'success' => false,
            'message' => 'Некоторые устройства нельзя заменить',
            'code' => 'REPLACEMENT_CONFLICT',
            'conflicts' => [[
                'barcode' => 'C13A0161000686',
                'reason' => 'partial_package',
            ]],
        ]);

    $this->assertDatabaseCount('module_replacements', 0);
});

it('returns a replacement conflict for a package with a reserved device', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = mobileReplacementStock(
        $warehouse,
        $fromGood,
        ['021259110205', '021259110206'],
        packageBarcode: 'C13A0161000687',
    );
    $stock['devices'][1]->update(['status' => DeviceStatusEnum::Reserved]);

    $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => 'PLC',
        'rows' => [['barcodes' => ['021259110205']]],
    ])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'REPLACEMENT_CONFLICT')
        ->assertJsonPath('conflicts.0.barcode', 'C13A0161000687')
        ->assertJsonPath('conflicts.0.reason', 'package_reserved');
});

it('returns a replacement conflict for an unavailable loose device', function (
    DeviceStatusEnum $status,
    string $reason,
) {
    $warehouse = Warehouse::factory()->create();
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = mobileReplacementStock($warehouse, $fromGood, ['021259110215']);
    $stock['devices'][0]->update(['status' => $status]);

    $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => 'PLC',
        'rows' => [['barcodes' => ['021259110215']]],
    ])
        ->assertUnprocessable()
        ->assertJsonPath('code', 'REPLACEMENT_CONFLICT')
        ->assertJsonPath('conflicts.0.barcode', '021259110215')
        ->assertJsonPath('conflicts.0.reason', $reason);
})->with([
    'pending' => [DeviceStatusEnum::Pending, 'not_in_stock'],
    'reserved' => [DeviceStatusEnum::Reserved, 'reserved'],
    'sold' => [DeviceStatusEnum::Sold, 'sold'],
]);

it('returns a same-module replacement conflict using the current good', function () {
    $warehouse = Warehouse::factory()->create();
    $currentGood = mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    mobileReplacementStock($warehouse, $currentGood, ['021259110225']);

    $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => 'PLC',
        'rows' => [['barcodes' => ['021259110225']]],
    ])
        ->assertUnprocessable()
        ->assertJsonPath('conflicts.0.reason', 'same_module');
});

it('returns a conflict when replacement date is before receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
    mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
    mobileReplacementStock($warehouse, $fromGood, ['021259110235'], '2026-09-06');

    $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '2026-09-05',
        'warehouse_id' => $warehouse->id,
        'new_module' => 'PLC',
        'rows' => [['barcodes' => ['021259110235']]],
    ])
        ->assertUnprocessable()
        ->assertJsonPath('conflicts.0.reason', 'before_receipt');
});

it('returns a conflict for an unknown device barcode', function () {
    $warehouse = Warehouse::factory()->create();

    $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => 'PLC',
        'rows' => [['barcodes' => ['021259110245']]],
    ])
        ->assertUnprocessable()
        ->assertJsonPath('conflicts.0.barcode', '021259110245')
        ->assertJsonPath('conflicts.0.reason', 'not_found');
});

it('uses the main warehouse and current date by default', function () {
    Carbon::setTestNow('2026-09-06 12:00:00');

    try {
        $warehouse = Warehouse::factory()->create(['id' => Warehouse::MainId]);
        $fromGood = mobileReplacementGood(36, '1-Фазный MA110U-GPRS', 10);
        mobileReplacementGood(41, '1-Фазный MA110U-PLC', 10);
        mobileReplacementStock($warehouse, $fromGood, ['021259110255']);

        $this->postJson('/api/mobile/v1/module-replacement', [
            'new_module' => 'PLC',
            'rows' => [['barcodes' => ['021259110255']]],
        ])->assertCreated();

        $replacement = ModuleReplacement::query()->sole();

        expect($replacement->date->format('Y-m-d'))->toBe('2026-09-06')
            ->and($replacement->warehouse_id)->toBe(Warehouse::MainId);
    } finally {
        Carbon::setTestNow();
    }
});

it('forbids sellers from module replacement endpoints', function (string $url, array $payload) {
    Sanctum::actingAs(mobileUser('seller'));

    $this->postJson($url, $payload)
        ->assertForbidden()
        ->assertJsonPath('success', false)
        ->assertJsonPath('code', 'ROLE_FORBIDDEN');
})->with([
    'scan' => [
        '/api/mobile/v1/module-replacement/scan',
        ['barcode' => '021259110265', 'new_module' => 'PLC'],
    ],
    'store' => [
        '/api/mobile/v1/module-replacement',
        ['new_module' => 'PLC', 'rows' => [['barcodes' => ['021259110265']]]],
    ],
]);

it('validates a replacement scan with Russian messages', function () {
    $this->postJson('/api/mobile/v1/module-replacement/scan', [
        'new_module' => 'WIFI',
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['barcode', 'new_module'])
        ->assertJsonPath('errors.barcode.0', 'Укажите штрихкод')
        ->assertJsonPath('errors.new_module.0', 'Новый модуль должен быть PLC, RF или GPRS')
        ->assertJsonStructure(['message', 'errors']);
});

it('validates replacement storage with Russian messages', function () {
    $this->postJson('/api/mobile/v1/module-replacement', [
        'date' => '06.09.2026',
        'warehouse_id' => 999999,
        'new_module' => 'WIFI',
        'note' => [],
        'rows' => [[
            'package_barcode' => [],
            'barcodes' => [],
        ]],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors([
            'date',
            'warehouse_id',
            'new_module',
            'note',
            'rows.0.package_barcode',
            'rows.0.barcodes',
        ])
        ->assertJsonPath('errors.date.0', 'Дата должна быть в формате ГГГГ-ММ-ДД')
        ->assertJsonPath('errors.warehouse_id.0', 'Выбранный склад не найден')
        ->assertJsonPath('errors.new_module.0', 'Новый модуль должен быть PLC, RF или GPRS')
        ->assertJsonPath('errors.note.0', 'Примечание должно быть строкой')
        ->assertJsonStructure(['message', 'errors']);
});

it('requires at least one replacement row', function () {
    $this->postJson('/api/mobile/v1/module-replacement', [
        'new_module' => 'PLC',
        'rows' => [],
    ])
        ->assertUnprocessable()
        ->assertJsonValidationErrors(['rows'])
        ->assertJsonPath('errors.rows.0', 'Добавьте хотя бы одно устройство');
});
