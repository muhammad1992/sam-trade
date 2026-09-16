<?php

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\DeviceStatusService;

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

beforeEach(function () {
    mobileCurrency();
    $this->statuses = app(DeviceStatusService::class);
});

function statusTestOrder(): Order
{
    return Order::withoutEvents(fn () => Order::create([
        'date' => now()->toDateString(),
        'warehouse_id' => Warehouse::factory()->create()->id,
        'status' => OrderStatusesEnum::PROCESSING,
    ]));
}

function orderOperations(Order $order): Builder
{
    return DeviceStatusOperation::query()
        ->where('source_type', $order->getMorphClass())
        ->where('source_id', $order->id);
}

it('confirms availability independently from quantity for every status', function (DeviceStatusEnum $initial) {
    $device = Device::factory()->create(['status' => $initial]);
    $confirmation = StockConfirmation::factory()->create();
    $balances = WarehouseBalance::query()->get()->toArray();

    $this->statuses->confirm($device, $confirmation, 'scan');
    RecalculateDeviceStatuses::run([$device->id]);

    expect($device->fresh()->status)->toBe($initial === DeviceStatusEnum::Reserved ? $initial : DeviceStatusEnum::InStock)
        ->and(WarehouseBalance::query()->get()->toArray())->toBe($balances);
})->with(DeviceStatusEnum::cases());

it('receives a device from every status and cancellation restores that status', function (DeviceStatusEnum $initial) {
    $device = Device::factory()->create(['status' => $initial]);
    $source = StockConfirmation::factory()->create();

    $this->statuses->receive($device, $source, 'receipt');
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->statuses->cancelSource($source);
    expect($device->fresh()->status)->toBe($initial);
})->with(DeviceStatusEnum::cases());

it('reads the previous operation once while preserving receipt history and cancellation', function (): void {
    $device = Device::factory()->create();
    $confirmation = StockConfirmation::factory()->create();
    $this->statuses->confirm($device, $confirmation, 'scan');
    $previous = $this->statuses->adjust($device, DeviceStatusEnum::Defective, $device, 'inspection');
    $receiptSource = StockConfirmation::factory()->create();
    $previousReads = 0;
    $recording = true;

    DB::listen(function (QueryExecuted $query) use ($previous, &$previousReads, &$recording): void {
        if ($recording && str_starts_with($query->sql, 'select')
            && str_contains($query->sql, '"device_status_operations"')
            && $query->bindings === [$previous->id]) {
            $previousReads++;
        }
    });

    try {
        $operation = $this->statuses->receive($device, $receiptSource, 'receipt');
    } finally {
        $recording = false;
    }

    expect($operation->before_state)->toBe($previous->after_state)
        ->and($operation->after_state)->toBe(array_replace($previous->after_state, [
            'status' => DeviceStatusEnum::InStock->value,
            'availability_source_type' => $receiptSource->getMorphClass(),
            'availability_source_id' => $receiptSource->id,
        ]))
        ->and($operation->previous_operation_id)->toBe($previous->id)
        ->and($device->fresh()->current_status_operation_id)->toBe($operation->id);

    $this->statuses->cancelSource($receiptSource);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Defective)
        ->and($device->fresh()->current_status_operation_id)->toBe($previous->id)
        ->and($previousReads)->toBe(1);
});

it('returns any registered device without requiring a receipt or sale', function (DeviceStatusEnum $initial, bool $resellable) {
    $device = Device::factory()->create(['status' => $initial]);
    $return = DeviceReturn::withoutEvents(fn () => DeviceReturn::create([
        'date' => now()->toDateString(), 'returner_name' => 'Fixture', 'is_resellable' => $resellable,
    ]));

    $this->statuses->returnDevice($device, $return, 'return');
    expect($device->fresh()->status)->toBe($resellable ? DeviceStatusEnum::InStock : DeviceStatusEnum::Defective);
    $this->statuses->cancelSource($return);
    expect($device->fresh()->status)->toBe($initial);
})->with(DeviceStatusEnum::cases())->with([true, false]);

it('preserves a reservation during confirmation and requires reverse cancellation order', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $order = statusTestOrder();
    $confirmation = StockConfirmation::factory()->create();
    $this->statuses->reserve($device, $order, 'reserve');
    $this->statuses->confirm($device, $confirmation, 'scan');

    expect($device->fresh()->active_order_id)->toBe($order->id);
    expect(fn () => $this->statuses->cancelSource($order))->toThrow(ValidationException::class);
    $this->statuses->cancelSource($confirmation);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved);
    $this->statuses->cancelSource($order);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('does not partially undo a multi-device confirmation when one device has a later operation', function () {
    [$first, $second] = Device::factory()->count(2)->create(['status' => DeviceStatusEnum::Sold])->all();
    $source = StockConfirmation::factory()->create();
    $this->statuses->confirm($first, $source, 'scan');
    $this->statuses->confirm($second, $source, 'scan');
    $this->statuses->reserve($second, statusTestOrder(), 'reserve');

    expect(fn () => $this->statuses->cancelSource($source))->toThrow(ValidationException::class);
    expect($first->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($second->fresh()->status)->toBe(DeviceStatusEnum::Reserved)
        ->and($source->statusOperations()->whereNotNull('cancelled_at')->count())->toBe(0);
});

it('does not reactivate a superseded or cancelled operation when its key is replayed', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $order = statusTestOrder();
    $this->statuses->reserve($device, $order, 'reserve');
    $sale = $this->statuses->sell($device, $order, 'sell');
    $source = StockConfirmation::factory()->create();
    $this->statuses->confirm($device, $source, 'scan');
    $replayed = $this->statuses->sell($device, $order, 'sell');
    expect($replayed->id)->toBe($sale->id)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->statuses->cancelSource($source);
    $this->statuses->cancelSource($order);
    $this->statuses->reserve($device, $order, 'reserve');
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('retains a newly registered device as Pending and removes its new package on cancellation', function () {
    $good = GoodFactory::new()->create(['id' => 11]);
    $package = DevicePackage::create(['barcode' => 'Cfixture', 'model_id' => $good->id]);
    $source = StockConfirmation::factory()->create(['device_package_id' => $package->id]);
    $device = $this->statuses->register('023260123456', $good->id);
    $this->statuses->confirm($device, $source, 'scan', $package->id, true);
    $this->statuses->cancelSource($source);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($device->fresh()->device_package_id)->toBeNull()
        ->and(DeviceStatusOperation::where('device_id', $device->id)->count())->toBe(2);
});

it('rejects unresolvable new barcodes without creating a device', function () {
    $good = GoodFactory::new()->create();
    expect(fn () => $this->statuses->register('unknown', $good->id))->toThrow(ValidationException::class);
    expect(Device::query()->count())->toBe(0);
});

it('preserves legacy status and idempotently establishes a baseline without a physical confirmation', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::Sold]);
    $baseline = $this->statuses->baseline($device);
    $this->statuses->baseline($device);
    RecalculateDeviceStatuses::run([$device->id]);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($device->fresh()->current_status_operation_id)->toBe($baseline->id)
        ->and(DeviceStatusOperation::query()->count())->toBe(1)
        ->and(StockConfirmation::query()->count())->toBe(0);
});

it('rejects cancellation of a legacy source without inventing its previous status', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $source = StockConfirmation::factory()->create();
    $this->statuses->baseline($device);
    expect(fn () => $this->statuses->cancelSource($source, [$device->id]))->toThrow(ValidationException::class);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('audits without writes and applies a repeatable baseline without changing quantities', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::Sold]);
    $this->artisan('trade:initialize-device-status-history')->assertSuccessful();
    expect(DeviceStatusOperation::query()->count())->toBe(0);
    $this->artisan('trade:initialize-device-status-history', ['--apply' => true])->assertSuccessful();
    $this->artisan('trade:initialize-device-status-history', ['--apply' => true])->assertSuccessful();
    expect(DeviceStatusOperation::query()->count())->toBe(1)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Sold);
});

it('refuses to drop an established history during migration rollback', function () {
    $this->statuses->baseline(Device::factory()->create());
    $migration = require module_path('Trade', 'database/migrations/2026_09_06_231959_create_device_status_history_tables.php');
    expect(fn () => $migration->down())->toThrow(RuntimeException::class, 'Device history exists');
    expect(DeviceStatusOperation::query()->count())->toBe(1);
});

it('records legacy repair model edits as subsequent operations that block cancellation', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $confirmation = StockConfirmation::factory()->create();
    $this->statuses->confirm($device, $confirmation, 'scan');
    $good = GoodFactory::new()->create();
    Modules\Repair\Models\Device::findOrFail($device->id)->update(['model_id' => $good->id]);
    expect($device->fresh()->currentStatusOperation->operation_type)->toBe('placement');
    expect(fn () => $this->statuses->cancelSource($confirmation))->toThrow(ValidationException::class);
    RecalculateDeviceStatuses::run([$device->id]);
    expect($device->fresh()->model_id)->toBe($good->id);
});

it('does not create an unresolvable registry entry through the legacy repair model', function () {
    $good = GoodFactory::new()->create();
    expect(fn () => Modules\Repair\Models\Device::create(['factory_number' => 'unknown', 'model_id' => $good->id]))
        ->toThrow(ValidationException::class);
    expect(Device::query()->count())->toBe(0);
});

it('rewinds the reservation when nothing happened to the device after the order', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $order = statusTestOrder();
    $this->statuses->reserve($device, $order, 'reserve');
    $this->statuses->sell($device, $order, 'sell');

    $this->statuses->detachFromOrder($order, [$device->id], 'order-selection-removed');

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->active_order_id)->toBeNull()
        ->and(orderOperations($order)->whereNull('cancelled_at')->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->where('device_id', $device->id)
            ->where('operation_type', 'release')->count())->toBe(0);
});

it('releases a device forward when a later document already changed it', function () {
    $good = GoodFactory::new()->create();
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $order = statusTestOrder();
    $this->statuses->reserve($device, $order, 'reserve');
    $sale = $this->statuses->sell($device, $order, 'sell');

    // Sotuvdan keyin qurilma boshqa hujjat bilan o'zgargan: orqaga o'rash uni bekor qilib yuborardi.
    $confirmation = StockConfirmation::factory()->create();
    $this->statuses->recordPlacement($device, $confirmation, 'model-changed', $device->device_package_id, $good->id);

    expect(fn () => $this->statuses->cancelSource($order, [$device->id]))->toThrow(ValidationException::class);

    $this->statuses->detachFromOrder($order, [$device->id], 'order-selection-removed');

    expect($device->fresh()->model_id)->toBe($good->id)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($device->fresh()->active_order_id)->toBeNull()
        ->and($device->fresh()->currentStatusOperation->operation_type)->toBe('release')
        ->and($sale->fresh()->cancellation_reason)->toBe('order-selection-removed')
        ->and(orderOperations($order)->whereNull('cancelled_at')->pluck('operation_type')->all())->toBe(['release']);
});

it('keeps a device owned by another order when it is detached from an old one', function () {
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $old = statusTestOrder();
    $this->statuses->reserve($device, $old, 'reserve');
    $this->statuses->sell($device, $old, 'sell');
    $this->statuses->adjust($device, DeviceStatusEnum::InStock, $device, 'manual');

    $current = statusTestOrder();
    $this->statuses->reserve($device, $current, 'reserve');

    $this->statuses->detachFromOrder($old, [$device->id], 'order-selection-removed');

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Reserved)
        ->and($device->fresh()->active_order_id)->toBe($current->id)
        ->and(orderOperations($old)->whereNull('cancelled_at')->pluck('operation_type')->all())->toBe(['release']);
});
