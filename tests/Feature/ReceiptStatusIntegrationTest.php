<?php

use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Livewire\BatchReceiptApp;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Mobile\Services\ReceiptService;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\DeviceStatusService;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
    $good = new Good(['name' => '1 фазный PLC', 'cost' => 1000, 'price' => 2000, 'status' => true]);
    $good->id = 1;
    $good->save();
    $this->warehouse = Warehouse::factory()->create();
    $this->actingAs(User::factory()->create());
    Gate::before(fn (): bool => true);
});

/** @param list<string> $barcodes */
function saveReceiptForStatusTest(int $warehouseId, array $barcodes = ['021250000401', '021250000402'], ?string $packageBarcode = null): Receipt
{
    $result = app(ReceiptService::class)->save([
        'date' => '2026-09-01',
        'warehouse_id' => $warehouseId,
        'rows' => [['item_id' => 1, 'amount' => 5, 'barcodes' => $barcodes, 'package_barcode' => $packageBarcode]],
    ]);

    return Receipt::query()->findOrFail($result['receipt_ids'][0]);
}

function receiptWarehouseAmountForStatusTest(int $warehouseId): float
{
    return (float) (WarehouseBalance::query()->where('warehouse_id', $warehouseId)->where('item_id', 1)->latest('date')->value('amount') ?? 0);
}

it('keeps web receipt quantity independent and does not replay serial effects on an ordinary edit', function () {
    $rows = [['item_id' => 1, 'amount' => 5, 'cost' => 1000, 'barcodes' => '021250000401, 021250000402']];
    $component = app(BatchReceiptApp::class);

    expect($component->save('2026-09-01', $this->warehouse->id, $rows)['success'])->toBeTrue();
    $receipt = Receipt::query()->sole();
    $initialOperations = DeviceStatusOperation::query()->count();
    $device = Device::query()->firstOrFail();
    $order = Order::create(['date' => '2026-09-01', 'warehouse_id' => $this->warehouse->id, 'status' => OrderStatusesEnum::PROCESSING]);
    app(DeviceStatusService::class)->reserve($device, $order, 'reserve-after-receipt');

    $rows[0]['cost'] = 1200;
    expect($component->save('2026-09-01', $this->warehouse->id, $rows, $receipt->id)['success'])->toBeTrue()
        ->and((float) $receipt->fresh()->amount)->toBe(5.0)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(5.0)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved)
        ->and(DeviceStatusOperation::query()->count())->toBe($initialOperations + 1);
});

it('deletes and restores receipt effects atomically while retaining serial history', function () {
    $receipt = saveReceiptForStatusTest($this->warehouse->id, packageBarcode: 'C-RECEIPT-401');
    $device = $receipt->devices()->firstOrFail();
    $packageId = $device->device_package_id;

    $receipt->delete();

    expect($receipt->fresh()->trashed())->toBeTrue()
        ->and($receipt->devices()->count())->toBe(2)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($device->fresh()->device_package_id)->toBeNull()
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(0.0);

    $receipt->restore();

    expect($receipt->fresh()->trashed())->toBeFalse()
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->device_package_id)->toBe($packageId)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(5.0)
        ->and($receipt->statusOperations()->where('operation_type', 'receipt')->count())->toBe(4);
});

it('rejects deleting a receipt when one serial has a later operation without cancelling the others', function () {
    $receipt = saveReceiptForStatusTest($this->warehouse->id);
    $first = $receipt->devices()->orderBy('devices.id')->firstOrFail();
    $later = saveReceiptForStatusTest($this->warehouse->id, [$first->barcode]);

    expect(fn () => $receipt->delete())->toThrow(ValidationException::class);

    expect($receipt->fresh()->trashed())->toBeFalse()
        ->and($later->fresh()->trashed())->toBeFalse()
        ->and($receipt->statusOperations()->whereNotNull('cancelled_at')->count())->toBe(0)
        ->and(Device::query()->where('status', DeviceStatusEnum::InStock)->count())->toBe(2)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(10.0);
});

it('cancels removed serials on web edit without deleting their history', function () {
    $receipt = saveReceiptForStatusTest($this->warehouse->id);
    $removed = Device::query()->where('barcode', '021250000401')->firstOrFail();
    $kept = Device::query()->where('barcode', '021250000402')->firstOrFail();
    $component = app(BatchReceiptApp::class);

    $result = $component->save('2026-09-01', $this->warehouse->id, [
        ['item_id' => 1, 'amount' => 4, 'cost' => 1000, 'barcodes' => $kept->barcode],
    ], $receipt->id);

    expect($result['success'])->toBeTrue()
        ->and($removed->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($kept->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($receipt->devices()->count())->toBe(2)
        ->and($receipt->activeDeviceIds())->toBe([$kept->id])
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(4.0);

    $receipt->delete();
    $receipt->restore();
    expect($removed->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($kept->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('does not restore previously removed serials after a subsequent empty receipt deletion', function () {
    $receipt = saveReceiptForStatusTest($this->warehouse->id, ['021250000401']);
    $device = $receipt->devices()->sole();
    $receipt->delete();
    $receipt->restore();

    expect(app(BatchReceiptApp::class)->save('2026-09-01', $this->warehouse->id, [
        ['item_id' => 1, 'amount' => 5, 'cost' => 1000, 'barcodes' => ''],
    ], $receipt->id)['success'])->toBeTrue();

    $receipt->delete();
    $receipt->restore();

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($receipt->activeDeviceIds())->toBe([]);
});

it('rolls back web receipt edits when a removed serial has a subsequent action', function () {
    $receipt = saveReceiptForStatusTest($this->warehouse->id);
    saveReceiptForStatusTest($this->warehouse->id, ['021250000401']);

    $result = app(BatchReceiptApp::class)->save('2026-09-02', $this->warehouse->id, [
        ['item_id' => 1, 'amount' => 3, 'cost' => 900, 'barcodes' => '021250000402'],
    ], $receipt->id);

    expect($result['success'])->toBeFalse()
        ->and((float) $receipt->fresh()->amount)->toBe(5.0)
        ->and($receipt->fresh()->date->format('Y-m-d'))->toBe('2026-09-01')
        ->and(count($receipt->activeDeviceIds()))->toBe(2)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(10.0);
});

it('rejects excessive web receipt serials without increasing quantity', function () {
    $result = app(BatchReceiptApp::class)->save('2026-09-01', $this->warehouse->id, [
        ['item_id' => 1, 'amount' => 1, 'barcodes' => '021250000401,021250000402'],
    ]);

    expect($result['success'])->toBeFalse()
        ->and(Receipt::query()->count())->toBe(0)
        ->and(Device::query()->count())->toBe(0)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(0.0);
});

it('requires manual legacy review before cancelling an old receipt without status history', function () {
    $receipt = Receipt::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => 1, 'date' => '2026-09-01', 'amount' => 5]);
    $device = Device::query()->create(['barcode' => '021250000401', 'factory_number' => '021250000401', 'model_id' => 1, 'status' => DeviceStatusEnum::InStock]);
    $receipt->devices()->attach($device->id);

    expect(fn () => $receipt->delete())->toThrow(ValidationException::class);

    expect($receipt->fresh()->trashed())->toBeFalse()
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(5.0);
});

it('rolls back every restored receipt effect if a later device no longer fits its former package', function () {
    $receipt = saveReceiptForStatusTest($this->warehouse->id, packageBarcode: 'C-RECEIPT-401');
    $devices = $receipt->devices()->orderBy('devices.id')->get();
    $receipt->delete();
    $otherPackage = DevicePackage::query()->create(['barcode' => 'C-LATER-402', 'model_id' => 1]);
    app(DeviceStatusService::class)->recordPlacement($devices->last()->fresh(), $otherPackage, 'later-placement', $otherPackage->id);
    $operationCount = DeviceStatusOperation::query()->count();

    expect(fn () => $receipt->restore())->toThrow(ValidationException::class);

    expect($receipt->fresh()->trashed())->toBeTrue()
        ->and($devices->first()->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($devices->first()->fresh()->device_package_id)->toBeNull()
        ->and($devices->last()->fresh()->device_package_id)->toBe($otherPackage->id)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(0.0)
        ->and(DeviceStatusOperation::query()->count())->toBe($operationCount);
});

it('recalculates quantity from the previous receipt date when the receipt moves later', function () {
    $receipt = saveReceiptForStatusTest($this->warehouse->id, ['021250000401']);

    $result = app(BatchReceiptApp::class)->save('2026-09-03', $this->warehouse->id, [
        ['item_id' => 1, 'amount' => 5, 'cost' => 1000, 'barcodes' => '021250000401'],
    ], $receipt->id);

    expect($result['success'])->toBeTrue()
        ->and(WarehouseBalance::query()->where('warehouse_id', $this->warehouse->id)->whereDate('date', '<', '2026-09-03')->count())->toBe(0)
        ->and(receiptWarehouseAmountForStatusTest($this->warehouse->id))->toBe(5.0)
        ->and($receipt->statusOperations()->count())->toBe(1);
});
