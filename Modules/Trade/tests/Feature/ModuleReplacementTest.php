<?php

use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\ModuleTypeEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Exceptions\ModuleReplacementConflictException;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\ModuleReplacement;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\DeviceStatusService;
use Modules\Trade\Services\ModuleReplacementService;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
});

function replacementGood(int $id, string $name, int $unitsPerPackage): Good
{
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
 * @return array{package: ?DevicePackage, devices: list<Device>, receipt: Receipt}
 */
function replacementStockDevices(
    Warehouse $warehouse,
    Good $good,
    array $barcodes,
    string $date,
    ?string $packageBarcode = null,
): array {
    $package = $packageBarcode !== null
        ? DevicePackage::create(['model_id' => $good->id, 'barcode' => $packageBarcode])
        : null;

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

    return ['package' => $package, 'devices' => $devices, 'receipt' => $receipt];
}

function replacementBalance(int $warehouseId, int $goodId, string $date): float
{
    return (float) WarehouseBalance::query()
        ->where('warehouse_id', $warehouseId)
        ->where('item_id', $goodId)
        ->whereDate('date', $date)
        ->value('amount');
}

function latestReplacementBalance(int $warehouseId, int $goodId): float
{
    return (float) (WarehouseBalance::query()
        ->where('warehouse_id', $warehouseId)
        ->where('item_id', $goodId)
        ->latest('date')
        ->value('amount') ?? 0);
}

function sellReplacementDevice(Device $device, Warehouse $warehouse, Good $good, string $date): Order
{
    $order = Order::create([
        'date' => $date,
        'warehouse_id' => $warehouse->id,
        'currency_id' => Currency::UZS_ID,
        'status' => OrderStatusesEnum::COMPLETED,
    ]);
    $orderItem = $order->items()->create([
        'item_id' => $good->id,
        'amount' => 1,
        'price' => 2000,
        'warehouse_id' => $warehouse->id,
    ]);
    $orderItem->devices()->attach($device->id);
    app(DeviceStatusService::class)->reserve($device, $order, 'fixture-reserve');
    app(DeviceStatusService::class)->sell($device, $order, 'fixture-sale');

    return $order;
}

function replacementConflict(callable $callback): ModuleReplacementConflictException
{
    try {
        $callback();
    } catch (ModuleReplacementConflictException $exception) {
        return $exception;
    }

    throw new RuntimeException('Ожидался конфликт замены модуля.');
}

it('moves in-stock package devices to the modified good and updates balances', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices(
        $warehouse,
        $fromGood,
        ['021259000001', '021259000002'],
        '2026-09-05',
        'C13A0161000682',
    );

    $replacement = app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'note' => 'Плановая замена',
        'rows' => [[
            'package_barcode' => 'C13A0161000682',
            'barcodes' => ['021259000001', '021259000002'],
        ]],
    ]);

    expect($replacement->date->format('Y-m-d'))->toBe('2026-09-06')
        ->and($replacement->new_module)->toBe(ModuleTypeEnum::PLC)
        ->and($replacement->devices)->toHaveCount(2)
        ->and($stock['package']?->fresh()->model_id)->toBe($toGood->id);

    foreach ($stock['devices'] as $device) {
        expect($device->fresh()->model_id)->toBe($toGood->id)
            ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);

        $this->assertDatabaseHas('module_replacement_devices', [
            'module_replacement_id' => $replacement->id,
            'device_id' => $device->id,
            'from_model_id' => $fromGood->id,
            'to_model_id' => $toGood->id,
            'device_package_id' => $stock['package']?->id,
        ]);
    }

    expect(replacementBalance($warehouse->id, $fromGood->id, '2026-09-06'))->toBe(0.0)
        ->and(replacementBalance($warehouse->id, $toGood->id, '2026-09-06'))->toBe(2.0);
});

it('keeps sold package devices on their original good', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices(
        $warehouse,
        $fromGood,
        ['021259000003', '021259000004'],
        '2026-09-05',
        'C13A0161000688',
    );
    sellReplacementDevice($stock['devices'][1], $warehouse, $fromGood, '2026-09-05');

    app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000003']]],
    ]);

    expect($stock['devices'][0]->fresh()->model_id)->toBe($toGood->id)
        ->and($stock['devices'][1]->fresh()->model_id)->toBe($fromGood->id)
        ->and($stock['devices'][1]->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($stock['package']?->fresh()->model_id)->toBe($toGood->id);
});

it('uses one requested module for devices with different phases', function () {
    $warehouse = Warehouse::factory()->create();
    $onePhaseGprs = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $onePhasePlc = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $threePhaseGprs = replacementGood(44, '3-Фазный MA309P-GPRS', 5);
    $threePhasePlc = replacementGood(46, '3-Фазный MA309P-PLC', 5);
    $onePhase = replacementStockDevices($warehouse, $onePhaseGprs, ['021259000005'], '2026-09-05');
    $threePhase = replacementStockDevices($warehouse, $threePhaseGprs, ['023259000006'], '2026-09-05');

    $replacement = app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [
            ['barcodes' => ['021259000005']],
            ['barcodes' => ['023259000006']],
        ],
    ]);

    expect($replacement->devices)->toHaveCount(2)
        ->and($onePhase['devices'][0]->fresh()->model_id)->toBe($onePhasePlc->id)
        ->and($threePhase['devices'][0]->fresh()->model_id)->toBe($threePhasePlc->id);
});

it('rejects a partial package', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices(
        $warehouse,
        $fromGood,
        ['021259000011', '021259000012'],
        '2026-09-05',
        'C13A0161000683',
    );

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [[
            'package_barcode' => 'C13A0161000683',
            'barcodes' => ['021259000011'],
        ]],
    ]));

    expect($exception->errorCode)->toBe('REPLACEMENT_CONFLICT')
        ->and($exception->conflicts)->toContain([
            'barcode' => 'C13A0161000683',
            'reason' => 'partial_package',
        ])
        ->and($stock['devices'][0]->fresh()->model_id)->toBe($fromGood->id)
        ->and($stock['package']?->fresh()->model_id)->toBe($fromGood->id);

    $this->assertDatabaseCount('module_replacements', 0);
});

it('rejects a package containing a reserved device', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices(
        $warehouse,
        $fromGood,
        ['021259000021', '021259000022'],
        '2026-09-05',
        'C13A0161000684',
    );
    $stock['devices'][1]->update(['status' => DeviceStatusEnum::Reserved]);

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [[
            'package_barcode' => 'C13A0161000684',
            'barcodes' => ['021259000021'],
        ]],
    ]));

    expect($exception->conflicts)->toContain([
        'barcode' => 'C13A0161000684',
        'reason' => 'package_reserved',
    ]);

    $this->assertDatabaseCount('module_replacements', 0);
});

it('rejects a loose device that is not in stock', function (DeviceStatusEnum $status, string $reason) {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $barcode = '02125900003'.$status->value;
    $stock = replacementStockDevices($warehouse, $fromGood, [$barcode], '2026-09-05');
    $stock['devices'][0]->update(['status' => $status]);

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => [$barcode]]],
    ]));

    expect($exception->conflicts)->toContain([
        'barcode' => $barcode,
        'reason' => $reason,
    ]);

    $this->assertDatabaseCount('module_replacements', 0);
})->with([
    'sold' => [DeviceStatusEnum::Sold, 'sold'],
    'reserved' => [DeviceStatusEnum::Reserved, 'reserved'],
    'pending' => [DeviceStatusEnum::Pending, 'not_in_stock'],
]);

it('compares the requested module with the current good module', function () {
    $warehouse = Warehouse::factory()->create();
    $currentGood = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices($warehouse, $currentGood, ['021259000041'], '2026-09-05');

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000041']]],
    ]));

    expect($exception->conflicts)->toContain([
        'barcode' => '021259000041',
        'reason' => 'same_module',
    ])
        ->and($stock['devices'][0]->fresh()->model_id)->toBe($currentGood->id);
});

it('rejects a replacement dated before the latest receipt', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    replacementGood(41, '1-Фазный MA110U-PLC', 10);
    replacementStockDevices($warehouse, $fromGood, ['021259000051'], '2026-09-06');

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-05',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000051']]],
    ]));

    expect($exception->conflicts)->toContain([
        'barcode' => '021259000051',
        'reason' => 'before_receipt',
    ]);

    $this->assertDatabaseCount('module_replacements', 0);
});

it('reports a barcode that does not belong to a known device', function () {
    $warehouse = Warehouse::factory()->create();

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000061']]],
    ]));

    expect($exception->conflicts)->toBe([[
        'barcode' => '021259000061',
        'reason' => 'not_found',
    ]]);
});

it('rejects a device whose current good is outside the model map', function () {
    $warehouse = Warehouse::factory()->create();
    $unknownGood = replacementGood(100, 'Неизвестный товар', 1);
    replacementGood(41, '1-Фазный MA110U-PLC', 10);
    replacementStockDevices($warehouse, $unknownGood, ['021259000071'], '2026-09-05');

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000071']]],
    ]));

    expect($exception->conflicts)->toContain([
        'barcode' => '021259000071',
        'reason' => 'unknown_model',
    ]);
});

it('rejects a device when the requested target good cannot be resolved', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    replacementStockDevices($warehouse, $fromGood, ['022259000081'], '2026-09-05');

    $exception = replacementConflict(fn () => app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['022259000081']]],
    ]));

    expect($exception->conflicts)->toContain([
        'barcode' => '022259000081',
        'reason' => 'no_target',
    ]);
});

it('restores devices packages and balances when a replacement is deleted', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices(
        $warehouse,
        $fromGood,
        ['021259000091', '021259000092'],
        '2026-09-05',
        'C13A0161000685',
    );
    $replacement = app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000091', '021259000092']]],
    ]);

    $replacement->delete();

    expect(ModuleReplacement::withTrashed()->findOrFail($replacement->id)->trashed())->toBeTrue()
        ->and($stock['package']?->fresh()->model_id)->toBe($fromGood->id)
        ->and(latestReplacementBalance($warehouse->id, $fromGood->id))->toBe(2.0)
        ->and(latestReplacementBalance($warehouse->id, $toGood->id))->toBe(0.0);

    foreach ($stock['devices'] as $device) {
        expect($device->fresh()->model_id)->toBe($fromGood->id)
            ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    }
});

it('blocks deletion after a replaced device has been sold', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices($warehouse, $fromGood, ['021259000101'], '2026-09-05');
    $replacement = app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000101']]],
    ]);
    $device = $stock['devices'][0]->fresh();
    sellReplacementDevice($device, $warehouse, $toGood, '2026-09-07');

    $exception = replacementConflict(fn () => $replacement->delete());

    expect($exception->conflicts)->toContain([
        'barcode' => '021259000101',
        'reason' => 'changed_since',
    ])
        ->and($device->fresh()->model_id)->toBe($toGood->id)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($replacement->fresh())->not->toBeNull();
});

it('supports a GPRS to PLC to RF replacement chain', function () {
    $warehouse = Warehouse::factory()->create();
    $gprsGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $plcGood = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $rfGood = replacementGood(42, '1-Фазный MA110U-RF', 10);
    $stock = replacementStockDevices($warehouse, $gprsGood, ['021259000111'], '2026-09-05');

    app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000111']]],
    ]);
    app(ModuleReplacementService::class)->create([
        'date' => '2026-09-07',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::RF,
        'rows' => [['barcodes' => ['021259000111']]],
    ]);

    expect($stock['devices'][0]->fresh()->model_id)->toBe($rfGood->id)
        ->and(latestReplacementBalance($warehouse->id, $gprsGood->id))->toBe(0.0)
        ->and(latestReplacementBalance($warehouse->id, $plcGood->id))->toBe(0.0)
        ->and(latestReplacementBalance($warehouse->id, $rfGood->id))->toBe(1.0);
});

it('reapplies a deleted replacement when it is restored', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    $toGood = replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices(
        $warehouse,
        $fromGood,
        ['021259000121', '021259000122'],
        '2026-09-05',
        'C13A0161000686',
    );
    $replacement = app(ModuleReplacementService::class)->create([
        'date' => '2026-09-06',
        'warehouse_id' => $warehouse->id,
        'new_module' => ModuleTypeEnum::PLC,
        'rows' => [['barcodes' => ['021259000121', '021259000122']]],
    ]);

    $replacement->delete();
    $replacement->restore();

    expect($stock['package']?->fresh()->model_id)->toBe($toGood->id)
        ->and(latestReplacementBalance($warehouse->id, $fromGood->id))->toBe(0.0)
        ->and(latestReplacementBalance($warehouse->id, $toGood->id))->toBe(2.0);

    foreach ($stock['devices'] as $device) {
        expect($device->fresh()->model_id)->toBe($toGood->id)
            ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    }
});

it('previews a boxed device as its whole package', function () {
    $warehouse = Warehouse::factory()->create();
    $fromGood = replacementGood(36, '1-Фазный MA110U-GPRS', 10);
    replacementGood(41, '1-Фазный MA110U-PLC', 10);
    $stock = replacementStockDevices(
        $warehouse,
        $fromGood,
        ['021259000131', '021259000132'],
        '2026-09-05',
        'C13A0161000687',
    );
    $stock['devices'][1]->update(['status' => DeviceStatusEnum::Sold]);

    $preview = app(ModuleReplacementService::class)->preview('021259000131', ModuleTypeEnum::PLC);

    expect($preview)->toMatchArray([
        'found' => true,
        'isPackage' => true,
        'barcode' => 'C13A0161000687',
        'expanded_from' => '021259000131',
        'from_item_id' => 36,
        'from_item_name' => '1-Фазный MA110U-GPRS',
        'to_item_id' => 41,
        'to_item_name' => '1-Фазный MA110U-PLC',
        'new_module' => 'PLC',
        'units_per_package' => 10,
        'in_stock' => 1,
        'sold' => 1,
        'reserved' => 0,
        'can_replace' => true,
        'reason' => null,
    ])->and($preview['devices'])->toBe([
        ['barcode' => '021259000131', 'status' => DeviceStatusEnum::InStock->value],
        ['barcode' => '021259000132', 'status' => DeviceStatusEnum::Sold->value],
    ]);
});
