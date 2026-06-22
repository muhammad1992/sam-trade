<?php

use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\DeviceReturnService;

function returnCurrencies(): void
{
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        if (! Currency::find($id)) {
            $currency = new Currency(['name' => $code, 'code' => $code]);
            $currency->id = $id;
            $currency->save();
        }
    }
}

function returnGood(): Good
{
    return Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);
}

/**
 * Приходдан kelgan (receipt_devices bog'langan) "В наличии" qurilma.
 */
function returnStockDevice(int $warehouseId, int $goodId, string $barcode): Device
{
    $receipt = Receipt::create([
        'date' => now()->format('Y-m-d'),
        'warehouse_id' => $warehouseId,
        'item_id' => $goodId,
        'amount' => 1,
        'cost' => null,
    ]);

    $device = Device::create([
        'barcode' => $barcode,
        'factory_number' => $barcode,
        'model_id' => $goodId,
        'status' => DeviceStatusEnum::InStock,
    ]);

    $receipt->devices()->attach($device->id);

    return $device;
}

/**
 * Qurilmani yakunlangan (COMPLETED) buyurtmada sotish -> Sold.
 */
function sellDevice(Device $device, int $warehouseId): Order
{
    $order = Order::create([
        'date' => now()->format('Y-m-d'),
        'warehouse_id' => $warehouseId,
        'currency_id' => Currency::UZS_ID,
        'status' => OrderStatusesEnum::COMPLETED,
    ]);

    $item = $order->items()->create([
        'item_id' => $device->model_id,
        'amount' => 1,
        'price' => 2000,
        'warehouse_id' => $warehouseId,
    ]);

    $item->devices()->attach($device->id);
    RecalculateDeviceStatuses::run([$device->id]);

    return $order;
}

function makeReturn(int $cashboxId, bool $resellable, float $amount): DeviceReturn
{
    return DeviceReturn::create([
        'date' => now()->format('Y-m-d'),
        'returner_name' => 'Аноним',
        'amount' => $amount,
        'currency_id' => Currency::UZS_ID,
        'cashbox_id' => $cashboxId,
        'is_resellable' => $resellable,
    ]);
}

beforeEach(function () {
    returnCurrencies();
});

it('refunds from the cashbox and frees a resellable returned device', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110200');
    sellDevice($device, $warehouse->id);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold);

    $return = makeReturn($cashbox->id, resellable: true, amount: 50000);
    $return->devices()->attach($device->id);

    app(DeviceReturnService::class)->applyEffects($return);

    // Qurilma bo'shadi -> "В наличии", eski sotuvning dona-bog'lanishi o'chdi
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseMissing('order_item_devices', ['device_id' => $device->id]);

    // Pul kassadan расход (Expense) bo'lib chiqdi
    $this->assertDatabaseHas('expenses', [
        'cashbox_id' => $cashbox->id,
        'currency_id' => Currency::UZS_ID,
        'amount' => 50000,
    ]);
    expect($return->fresh()->expense_id)->not->toBeNull();
});

it('marks a non-resellable returned device as defective', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110201');
    sellDevice($device, $warehouse->id);

    $return = makeReturn($cashbox->id, resellable: false, amount: 30000);
    $return->devices()->attach($device->id);

    app(DeviceReturnService::class)->applyEffects($return);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Defective);
    // Брак ham eski sotuvning dona-bog'lanishidan uziladi (годен kabi)
    $this->assertDatabaseMissing('order_item_devices', ['device_id' => $device->id]);
    $this->assertDatabaseHas('expenses', ['cashbox_id' => $cashbox->id, 'amount' => 30000]);
});

it('creates no expense when the refund amount is zero', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110202');

    $return = makeReturn($cashbox->id, resellable: true, amount: 0);
    $return->devices()->attach($device->id);

    app(DeviceReturnService::class)->applyEffects($return);

    expect(Expense::count())->toBe(0)
        ->and($return->fresh()->expense_id)->toBeNull();
});

it('reverts the expense when the return is deleted', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110203');

    $return = makeReturn($cashbox->id, resellable: true, amount: 40000);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyEffects($return);

    expect(Expense::whereNull('deleted_at')->count())->toBe(1);

    $return->delete();

    expect(Expense::whereNull('deleted_at')->count())->toBe(0);
});

it('restores the same expense without duplicating it on restore', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110204');

    $return = makeReturn($cashbox->id, resellable: true, amount: 45000);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyEffects($return);

    expect(Expense::count())->toBe(1);

    $return->delete();
    expect(Expense::whereNull('deleted_at')->count())->toBe(0)
        ->and(Expense::withTrashed()->count())->toBe(1);

    $return->restore();
    // Aynan o'sha расход tiklanadi — yangisi yaratilmaydi
    expect(Expense::whereNull('deleted_at')->count())->toBe(1)
        ->and(Expense::withTrashed()->count())->toBe(1);
});
