<?php

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\DeviceStatusService;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    $this->actor = mobileUser();
    Sanctum::actingAs($this->actor);
});

it('confirms every lifecycle status without changing stock quantities', function (DeviceStatusEnum $before, DeviceStatusEnum $after) {
    $good = mobileGood();
    $warehouse = Warehouse::factory()->create();
    $balance = WarehouseBalance::create(['warehouse_id' => $warehouse->id, 'item_id' => $good->id, 'date' => '2026-09-06', 'amount' => 0]);
    $device = mobileStockDevice($good->id, '021250900001', $before);

    $response = $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(),
        'barcodes' => [$device->barcode],
    ])->assertCreated()->assertJsonPath('data.accepted.0.status', $after->value)->assertJsonCount(0, 'data.errors');

    expect($device->fresh()->status)->toBe($after)
        ->and((float) $balance->fresh()->amount)->toBe(0.0)
        ->and(Receipt::query()->count())->toBe(0)
        ->and(Order::query()->count())->toBe(0);

    $this->postJson('/api/mobile/v1/stock-confirmations/'.$response->json('data.id').'/cancel', ['reason' => 'Ошибочный скан'])
        ->assertOk()->assertJsonPath('data.cancelled_by', $this->actor->id);

    expect($device->fresh()->status)->toBe($before)
        ->and((float) $balance->fresh()->amount)->toBe(0.0);
})->with([
    'pending' => [DeviceStatusEnum::Pending, DeviceStatusEnum::InStock],
    'in stock' => [DeviceStatusEnum::InStock, DeviceStatusEnum::InStock],
    'reserved' => [DeviceStatusEnum::Reserved, DeviceStatusEnum::Reserved],
    'sold' => [DeviceStatusEnum::Sold, DeviceStatusEnum::InStock],
    'defective' => [DeviceStatusEnum::Defective, DeviceStatusEnum::InStock],
    'returned to factory' => [DeviceStatusEnum::Returned, DeviceStatusEnum::InStock],
]);

it('records valid new serials and caches partial results for an identical retry', function () {
    mobileCurrency();
    $good = new Good(['name' => 'Resolved standard model', 'status' => true]);
    $good->id = 11;
    $good->save();
    $payload = [
        'request_key' => (string) Str::uuid(),
        'package_barcode' => 'C-CONFIRM-NEW',
        'barcodes' => ['023250900002', 'unknown-serial', '023250900002'],
    ];

    $response = $this->postJson('/api/mobile/v1/stock-confirmations', $payload)
        ->assertCreated()->assertJsonCount(1, 'data.accepted')->assertJsonPath('data.errors.0.reason', 'unknown_model');
    $operationCount = DeviceStatusOperation::query()->count();
    $this->postJson('/api/mobile/v1/stock-confirmations', $payload)->assertCreated()->assertExactJson($response->json());

    expect(StockConfirmation::query()->count())->toBe(1)
        ->and(DeviceStatusOperation::query()->count())->toBe($operationCount)
        ->and(Device::query()->where('barcode', 'unknown-serial')->exists())->toBeFalse();
    $device = Device::query()->where('barcode', '023250900002')->sole();
    expect($device->factory_number)->toBe('023250900002')->and($device->device_package_id)->not->toBeNull();

    $id = $response->json('data.id');
    $this->postJson("/api/mobile/v1/stock-confirmations/{$id}/cancel")->assertOk();
    $this->postJson("/api/mobile/v1/stock-confirmations/{$id}/cancel")->assertOk();
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Pending)->and($device->fresh()->device_package_id)->toBeNull();
});

it('preserves unscanned members and existing box membership in loose confirmation', function () {
    $good = mobileGood(['units_per_package' => 12]);
    $package = DevicePackage::create(['barcode' => 'C-PARTIAL', 'model_id' => $good->id]);
    $scanned = mobileStockDevice($good->id, '021250900003', DeviceStatusEnum::Pending);
    $unscanned = mobileStockDevice($good->id, '021250900004', DeviceStatusEnum::Sold);
    $unscanned->update(['device_package_id' => $package->id]);

    $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'package_barcode' => $package->barcode, 'barcodes' => [$scanned->barcode],
    ])->assertCreated();
    expect($scanned->fresh()->device_package_id)->toBe($package->id)
        ->and($unscanned->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($unscanned->fresh()->device_package_id)->toBe($package->id);

    $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'barcodes' => [$scanned->barcode],
    ])->assertCreated();
    expect($scanned->fresh()->device_package_id)->toBe($package->id);
});

it('does not move devices across boxes and reports identity and model conflicts individually', function () {
    $good = mobileGood();
    $otherGood = mobileGood();
    $package = DevicePackage::create(['barcode' => 'C-TARGET', 'model_id' => $good->id]);
    $otherPackage = DevicePackage::create(['barcode' => 'C-OTHER', 'model_id' => $good->id]);
    $moved = mobileStockDevice($good->id, '021250900005', DeviceStatusEnum::Pending);
    $moved->update(['device_package_id' => $otherPackage->id]);
    $wrongModel = mobileStockDevice($otherGood->id, '021250900006', DeviceStatusEnum::Pending);
    $wrongIdentity = mobileStockDevice($good->id, '021250900007', DeviceStatusEnum::Pending);
    $wrongIdentity->update(['factory_number' => 'DIFFERENT']);
    $valid = mobileStockDevice($good->id, '021250900008', DeviceStatusEnum::Pending);

    $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(),
        'package_barcode' => $package->barcode,
        'barcodes' => [$moved->barcode, $wrongModel->barcode, $wrongIdentity->barcode, $valid->barcode],
    ])->assertCreated()->assertJsonCount(1, 'data.accepted')
        ->assertJsonPath('data.errors.0.reason', 'already_packaged')
        ->assertJsonPath('data.errors.1.reason', 'package_model_mismatch')
        ->assertJsonPath('data.errors.2.reason', 'identity_conflict');
    expect($moved->fresh()->device_package_id)->toBe($otherPackage->id)
        ->and($wrongModel->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($wrongIdentity->fresh()->status)->toBe(DeviceStatusEnum::Pending);
});

it('rejects a new mixed-model box before creating any device operations', function () {
    $first = mobileStockDevice(mobileGood()->id, '021250900009', DeviceStatusEnum::Pending);
    $second = mobileStockDevice(mobileGood()->id, '021250900010', DeviceStatusEnum::Pending);

    $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'package_barcode' => 'C-MIXED', 'barcodes' => [$first->barcode, $second->barcode],
    ])->assertUnprocessable()->assertJsonValidationErrors('package_barcode');
    expect(DevicePackage::query()->count())->toBe(0)
        ->and(StockConfirmation::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0);
});

it('does not create a box or device when every serial is unresolved', function () {
    $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'package_barcode' => 'C-EMPTY', 'barcodes' => ['unknown'],
    ])->assertCreated()->assertJsonCount(0, 'data.accepted')->assertJsonCount(1, 'data.errors');
    expect(Device::query()->count())->toBe(0)->and(DevicePackage::query()->count())->toBe(0);
});

it('enforces replay identity and payload and limits history to author or director', function () {
    $device = mobileStockDevice(mobileGood()->id, '021250900011');
    $payload = ['request_key' => (string) Str::uuid(), 'barcodes' => [$device->barcode]];
    $id = $this->postJson('/api/mobile/v1/stock-confirmations', $payload)->assertCreated()->json('data.id');
    $this->postJson('/api/mobile/v1/stock-confirmations', [...$payload, 'note' => 'different'])
        ->assertUnprocessable()->assertJsonValidationErrors('request_key');
    $this->getJson("/api/mobile/v1/stock-confirmations/{$id}")->assertOk()->assertJsonCount(1, 'data.devices');

    Sanctum::actingAs(mobileUser());
    $this->postJson('/api/mobile/v1/stock-confirmations', $payload)->assertForbidden();
    $this->getJson("/api/mobile/v1/stock-confirmations/{$id}")->assertForbidden();
    $this->postJson("/api/mobile/v1/stock-confirmations/{$id}/cancel")->assertForbidden();

    Sanctum::actingAs(mobileUser('director'));
    $this->postJson('/api/mobile/v1/stock-confirmations', $payload)->assertForbidden();
    $this->getJson("/api/mobile/v1/stock-confirmations/{$id}")->assertOk();
    $this->postJson("/api/mobile/v1/stock-confirmations/{$id}/cancel")->assertOk();
});

it('rejects cancellation of the entire document when one device has a later confirmation', function () {
    $good = mobileGood();
    $first = mobileStockDevice($good->id, '021250900012', DeviceStatusEnum::Pending);
    $second = mobileStockDevice($good->id, '021250900013', DeviceStatusEnum::Pending);
    $id = $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'barcodes' => [$first->barcode, $second->barcode],
    ])->assertCreated()->json('data.id');
    $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'barcodes' => [$second->barcode],
    ])->assertCreated();

    $this->postJson("/api/mobile/v1/stock-confirmations/{$id}/cancel")->assertUnprocessable();
    expect($first->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($second->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and(StockConfirmation::findOrFail($id)->cancelled_at)->toBeNull();
});

it('rolls back every accepted operation on a system failure', function () {
    $good = mobileGood();
    $first = mobileStockDevice($good->id, '021250900014', DeviceStatusEnum::Pending);
    $second = mobileStockDevice($good->id, '021250900015', DeviceStatusEnum::Pending);
    $statuses = app(DeviceStatusService::class);
    $calls = 0;
    $this->mock(DeviceStatusService::class)->shouldReceive('confirm')->andReturnUsing(
        function (...$arguments) use ($statuses, &$calls) {
            if (++$calls === 2) {
                throw new RuntimeException('Storage failure');
            }

            return $statuses->confirm(...$arguments);
        },
    );

    $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'barcodes' => [$first->barcode, $second->barcode],
    ])->assertServerError();
    expect($first->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and(StockConfirmation::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0);
});

it('blocks other roles and validates scan inputs', function () {
    $this->postJson('/api/mobile/v1/stock-confirmations', [])->assertUnprocessable()
        ->assertJsonValidationErrors(['request_key', 'barcodes']);
    Sanctum::actingAs(mobileUser('seller'));
    $this->postJson('/api/mobile/v1/stock-confirmations', [])->assertForbidden();
});

it('protects boxes referenced by device history after confirmation cancellation', function () {
    $device = mobileStockDevice(mobileGood()->id, '021250900016', DeviceStatusEnum::Pending);
    $result = $this->postJson('/api/mobile/v1/stock-confirmations', [
        'request_key' => (string) Str::uuid(), 'package_barcode' => 'C-HISTORY', 'barcodes' => [$device->barcode],
    ])->assertCreated()->json('data');
    $this->postJson('/api/mobile/v1/stock-confirmations/'.$result['id'].'/cancel')->assertOk();

    expect(fn () => DevicePackage::findOrFail($result['package_id'])->delete())->toThrow(ValidationException::class);
});

it('lists only the storekeepers own confirmations and lets the director see all history', function () {
    $owner = mobileUser('storekeeper');
    $other = mobileUser('storekeeper');
    $mine = StockConfirmation::factory()->create(['created_by' => $owner->id]);
    $theirs = StockConfirmation::factory()->create(['created_by' => $other->id]);
    Sanctum::actingAs($owner);
    $this->getJson('/api/mobile/v1/stock-confirmations')->assertSuccessful()
        ->assertJsonCount(1, 'data.items')->assertJsonPath('data.items.0.id', $mine->id);
    Sanctum::actingAs(mobileUser('director'));
    $this->getJson('/api/mobile/v1/stock-confirmations')->assertSuccessful()
        ->assertJsonCount(2, 'data.items')->assertJsonPath('data.items.0.id', $theirs->id);
});
