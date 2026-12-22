<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Filament\Resources\OutFlowResource\Pages\ListOutFlows;
use Modules\Inventory\Livewire\OutflowsApp;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Inventory\Services\WriteOffService;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\DeviceHistoryService;
use Modules\Trade\Services\DeviceStatusService;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    $currency = new Currency(['name' => 'сум', 'code' => 'uzs']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->allowAll = true;
    Gate::before(fn (): ?bool => $this->allowAll ? true : null);

    $this->warehouse = Warehouse::factory()->create(['name' => 'Склад Офис Паст']);
    $this->good = GoodFactory::new()->create(['name' => '1-Фазный MA110P']);
    $this->otherGood = GoodFactory::new()->create(['name' => 'AJ-102 Концентратор']);

    foreach ([$this->good, $this->otherGood] as $good) {
        Receipt::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $good->id, 'date' => '2026-11-01', 'amount' => 10]);
    }
});

function stockDevice(Good $good, DeviceStatusEnum $status = DeviceStatusEnum::InStock, array $attributes = []): Device
{
    return Device::factory()->create(['model_id' => $good->id, 'status' => $status, ...$attributes]);
}

function returnedDevice(Good $good, bool $resellable): Device
{
    $device = stockDevice($good, DeviceStatusEnum::Sold);
    $return = DeviceReturn::query()->create(['date' => '2026-11-05', 'returner_name' => 'Клиент', 'is_resellable' => $resellable]);
    $return->devices()->attach($device);
    app(DeviceStatusService::class)->returnDevice($device, $return, 'return');

    return $device->refresh();
}

function saveWriteoff(array $data): array
{
    return app()->call([app(OutflowsApp::class), 'saveWriteoff'], ['data' => [
        'date' => '2026-11-10', 'warehouse_id' => test()->warehouse->id, ...$data,
    ]]);
}

function stockOf(Good $good): float
{
    return (float) WarehouseBalance::query()->where('item_id', $good->id)->orderByDesc('date')->value('amount');
}

it('writes off scanned devices with one document per product', function (): void {
    $devices = [stockDevice($this->good), stockDevice($this->good), stockDevice($this->otherGood)];

    $result = saveWriteoff(['device_ids' => array_column($devices, 'id'), 'note' => ' Потеряны ']);

    expect($result)->toMatchArray(['success' => true, 'message' => 'Создано списаний: 2'])
        ->and(OutFlow::query()->orderBy('item_id')->pluck('amount', 'item_id')->all())->toBe([$this->good->id => 2, $this->otherGood->id => 1])
        ->and(OutFlow::query()->pluck('note')->unique()->all())->toBe(['Потеряны'])
        ->and(stockOf($this->good))->toBe(8.0)
        ->and(stockOf($this->otherGood))->toBe(9.0);

    foreach ($devices as $device) {
        expect($device->refresh()->status)->toBe(DeviceStatusEnum::WrittenOff);
    }

    $event = app(DeviceHistoryService::class)->timeline($devices[0])->first();
    expect($event)->toMatchArray(['type' => 'writeoff', 'label' => 'Списание', 'details' => 'Склад Офис Паст', 'actor_name' => $this->user->name])
        ->and($event['status_to'])->toBe(DeviceStatusEnum::WrittenOff);

    $row = collect(app(OutflowsApp::class)->loadRows('2026-11-01', '2026-11-30')['rows'])->firstWhere('item_id', $this->good->id);
    expect($row['devices_count'])->toBe(2);
});

it('changes only the status of defective devices returned by customers', function (): void {
    $returned = returnedDevice($this->good, resellable: false);
    $damagedInStock = stockDevice($this->good, DeviceStatusEnum::Defective);

    expect(array_column(app(WriteOffService::class)->scan($returned->barcode)['devices'], 'affects_stock'))->toBe([false])
        ->and(array_column(app(WriteOffService::class)->scan($damagedInStock->barcode)['devices'], 'affects_stock'))->toBe([true]);

    expect(saveWriteoff(['device_ids' => [$returned->id, $damagedInStock->id]])['success'])->toBeTrue()
        ->and(OutFlow::query()->sole()->amount)->toBe(1)
        ->and(stockOf($this->good))->toBe(9.0)
        ->and($returned->refresh()->status)->toBe(DeviceStatusEnum::WrittenOff)
        ->and($damagedInStock->refresh()->status)->toBe(DeviceStatusEnum::WrittenOff);
});

it('recognises defective returns made before the status history existed', function (): void {
    $device = stockDevice($this->good, DeviceStatusEnum::Defective);
    $return = DeviceReturn::query()->create(['date' => '2026-11-05', 'returner_name' => 'Клиент', 'is_resellable' => false]);
    $return->devices()->attach($device);

    expect(saveWriteoff(['device_ids' => [$device->id]])['success'])->toBeTrue()
        ->and(OutFlow::query()->sole()->amount)->toBe(0)
        ->and(stockOf($this->good))->toBe(10.0);
});

it('reduces stock again once a returned device was received anew', function (): void {
    $device = returnedDevice($this->good, resellable: false);
    $statuses = app(DeviceStatusService::class);
    $statuses->receive($device, Receipt::query()->where('item_id', $this->good->id)->sole(), 'receive');
    $statuses->adjust($device, DeviceStatusEnum::Defective, $device, 'manual');

    saveWriteoff(['device_ids' => [$device->id]]);

    expect(stockOf($this->good))->toBe(9.0);
});

it('scans a factory number or a whole box and explains every rejected device', function (): void {
    $package = DevicePackage::query()->create(['barcode' => 'C-BOX-1', 'model_id' => $this->good->id]);
    $available = stockDevice($this->good, attributes: ['device_package_id' => $package->id]);
    $sold = stockDevice($this->good, DeviceStatusEnum::Sold, ['device_package_id' => $package->id]);
    $service = app(WriteOffService::class);

    expect($service->scan(" {$available->barcode} ")['devices'])->toBe([[
        'id' => $available->id, 'barcode' => $available->barcode, 'item_id' => $this->good->id, 'defective' => false, 'affects_stock' => true,
    ]]);

    $box = $service->scan('c-box-1');
    expect(array_column($box['devices'], 'id'))->toBe([$available->id])
        ->and($box['rejected'])->toBe([['barcode' => $sold->barcode, 'reason' => 'статус «Продано»']])
        ->and($service->scan('nope'))->toBe(['devices' => [], 'rejected' => [['barcode' => 'nope', 'reason' => 'не найден в базе']]]);
});

it('refuses devices that are not available and saves nothing', function (DeviceStatusEnum $status): void {
    $available = stockDevice($this->good);
    $unavailable = stockDevice($this->good, $status);

    $result = saveWriteoff(['device_ids' => [$available->id, $unavailable->id]]);

    expect($result['success'])->toBeFalse()
        ->and($result['message'])->toContain($unavailable->barcode, $status->label())
        ->and(OutFlow::query()->exists())->toBeFalse()
        ->and($available->refresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($unavailable->refresh()->status)->toBe($status);
})->with([
    DeviceStatusEnum::Pending, DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold, DeviceStatusEnum::Returned, DeviceStatusEnum::WrittenOff,
]);

it('requires an explicit confirmation for goods without a factory number', function (): void {
    $items = [['item_id' => $this->good->id, 'amount' => 3]];

    expect(saveWriteoff(['items' => $items]))->toMatchArray(['success' => false, 'message' => 'Подтвердите списание без заводского номера.'])
        ->and(OutFlow::query()->exists())->toBeFalse()
        ->and(saveWriteoff(['items' => $items, 'confirmed_without_serial' => true])['success'])->toBeTrue()
        ->and(OutFlow::query()->sole()->amount)->toBe(3)
        ->and(stockOf($this->good))->toBe(7.0);
});

it('validates the write-off form', function (array $data, string $field): void {
    $result = saveWriteoff($data);

    expect($result['success'])->toBeFalse()
        ->and($result['errors'])->toHaveKey($field)
        ->and(OutFlow::query()->exists())->toBeFalse();
})->with([
    'nothing selected' => [['device_ids' => [], 'items' => []], 'device_ids'],
    'no warehouse' => [['device_ids' => [1], 'warehouse_id' => null], 'warehouse_id'],
    'no date' => [['device_ids' => [1], 'date' => null], 'date'],
    'zero quantity' => [['items' => [['item_id' => 1, 'amount' => 0]], 'confirmed_without_serial' => true], 'items.0.amount'],
    'unknown device' => [['device_ids' => [999999]], 'devices'],
]);

it('restores previous statuses and stock when a write-off is deleted', function (): void {
    $inStock = stockDevice($this->good);
    $defective = stockDevice($this->good, DeviceStatusEnum::Defective);
    saveWriteoff(['device_ids' => [$inStock->id, $defective->id]]);
    $outflow = OutFlow::query()->sole();

    Livewire::test(ListOutFlows::class)
        ->callAction('delete', arguments: ['record' => $outflow->id])
        ->assertDispatched('list-page-records-changed');

    expect($outflow->refresh()->trashed())->toBeTrue()
        ->and($inStock->refresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($defective->refresh()->status)->toBe(DeviceStatusEnum::Defective)
        ->and(stockOf($this->good))->toBe(10.0)
        ->and(app(DeviceHistoryService::class)->timeline($inStock)->first()['source_deleted'])->toBeTrue()
        ->and(saveWriteoff(['device_ids' => [$inStock->id]])['success'])->toBeTrue();
});

it('keeps the write-off when a device already has a later action', function (string $action): void {
    $device = stockDevice($this->good);
    saveWriteoff(['device_ids' => [$device->id]]);
    $outflow = OutFlow::query()->sole();
    app(DeviceStatusService::class)->confirm($device, StockConfirmation::factory()->create(), 'scan');

    Livewire::test(ListOutFlows::class)
        ->callAction($action, arguments: ['record' => $outflow->id, 'ids' => [$outflow->id]])
        ->assertNotified("Устройство {$device->barcode}: сначала отмените последующее действие.")
        ->assertNotDispatched('list-page-records-changed');

    expect($outflow->refresh()->trashed())->toBeFalse()->and(stockOf($this->good))->toBe(9.0);
})->with(['delete', 'deleteSelected']);

it('adds and removes devices when editing and recalculates both dates', function (): void {
    [$kept, $removed, $added] = [stockDevice($this->good), stockDevice($this->good), stockDevice($this->good)];
    saveWriteoff(['device_ids' => [$kept->id, $removed->id]]);
    $outflow = OutFlow::query()->sole();

    $result = saveWriteoff(['id' => $outflow->id, 'date' => '2026-11-04', 'device_ids' => [$kept->id, $added->id]]);

    expect($result)->toMatchArray(['success' => true, 'message' => 'Списание изменено'])
        ->and($outflow->refresh()->amount)->toBe(2)
        ->and($removed->refresh()->status)->toBe(DeviceStatusEnum::InStock)
        ->and($added->refresh()->status)->toBe(DeviceStatusEnum::WrittenOff)
        ->and(WarehouseBalance::query()->where('item_id', $this->good->id)->orderBy('date')->get()->map(fn (WarehouseBalance $balance): array => [$balance->date->toDateString(), (float) $balance->amount])->all())
        ->toBe([['2026-11-01', 10.0], ['2026-11-04', 8.0]]);

    saveWriteoff(['id' => $outflow->id, 'device_ids' => [$kept->id, $removed->id]]);
    expect($removed->refresh()->status)->toBe(DeviceStatusEnum::WrittenOff)
        ->and($added->refresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('rejects edits that would change the kind or product of a write-off', function (): void {
    $device = stockDevice($this->good);
    saveWriteoff(['device_ids' => [$device->id]]);
    $serial = OutFlow::query()->sole();
    saveWriteoff(['items' => [['item_id' => $this->good->id, 'amount' => 1]], 'confirmed_without_serial' => true]);
    $quantity = OutFlow::query()->latest('id')->first();

    expect(saveWriteoff(['id' => $serial->id, 'device_ids' => [$device->id, stockDevice($this->otherGood)->id]])['success'])->toBeFalse()
        ->and(saveWriteoff(['id' => $serial->id, 'items' => [['item_id' => $this->good->id, 'amount' => 1]], 'confirmed_without_serial' => true])['success'])->toBeFalse()
        ->and(saveWriteoff(['id' => $quantity->id, 'device_ids' => [stockDevice($this->good)->id]])['success'])->toBeFalse()
        ->and($device->refresh()->status)->toBe(DeviceStatusEnum::WrittenOff);
});

it('does not let the status be set or cleared by hand', function (): void {
    $statuses = app(DeviceStatusService::class);
    $device = stockDevice($this->good);

    expect(fn () => $statuses->adjust($device, DeviceStatusEnum::WrittenOff, $device, 'manual'))->toThrow(ValidationException::class);

    saveWriteoff(['device_ids' => [$device->id]]);
    expect(fn () => $statuses->adjust($device, DeviceStatusEnum::InStock, $device, 'manual'))->toThrow(ValidationException::class);
});

it('checks write-off permissions', function (): void {
    $outflow = OutFlow::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-10', 'amount' => 1]);
    $this->allowAll = false;
    $this->user->givePermissionTo(Permission::findOrCreate('ViewAny:OutFlow', 'web'));

    Livewire::test(OutflowsApp::class)->call('scanWriteoff', '1')->assertForbidden();
    Livewire::test(OutflowsApp::class)->call('saveWriteoff', [])->assertForbidden();
    Livewire::test(OutflowsApp::class)->call('saveWriteoff', ['id' => $outflow->id])->assertForbidden();
});
