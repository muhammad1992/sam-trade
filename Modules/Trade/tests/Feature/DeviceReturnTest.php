<?php

use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceReturnPayment;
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

function makeReturn(bool $resellable): DeviceReturn
{
    return DeviceReturn::create([
        'date' => now()->format('Y-m-d'),
        'returner_name' => 'Аноним',
        'is_resellable' => $resellable,
    ]);
}

function addPayment(DeviceReturn $return, int $cashboxId, float $amount): DeviceReturnPayment
{
    return $return->payments()->create([
        'date' => now()->format('Y-m-d'),
        'amount' => $amount,
        'currency_id' => Currency::UZS_ID,
        'cashbox_id' => $cashboxId,
    ]);
}

function cashboxBalance(int $cashboxId): float
{
    return (float) (CashboxBalance::query()
        ->where('cashbox_id', $cashboxId)
        ->where('currency_id', Currency::UZS_ID)
        ->orderByDesc('date')
        ->value('amount') ?? 0);
}

beforeEach(function () {
    returnCurrencies();
});

it('deletes a receipt that has linked devices without a foreign-key error', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110210');
    $receipt = $device->receipts()->firstOrFail();

    // receipt_devices.receipt_id FK RESTRICT — observer pivotni uzmasa, FK xato berardi.
    $receipt->delete();

    $this->assertModelMissing($receipt);
    $this->assertDatabaseMissing('receipt_devices', ['receipt_id' => $receipt->id]);
    // Qurilma yozuvi qoladi, lekin приходдан chiqib -> Ожидается (Pending).
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Pending);
});

it('refunds from the cashbox and frees a resellable returned device', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110200');
    sellDevice($device, $warehouse->id);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold);

    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    addPayment($return, $cashbox->id, 50000);

    // Qurilma bo'shadi -> "В наличии", eski sotuvning dona-bog'lanishi o'chdi
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseMissing('order_item_devices', ['device_id' => $device->id]);

    // Pul device_return_payments orqali kassadan ayrildi
    $this->assertDatabaseHas('device_return_payments', [
        'device_return_id' => $return->id,
        'cashbox_id' => $cashbox->id,
        'amount' => 50000,
    ]);
    expect(cashboxBalance($cashbox->id))->toBe(-50000.0);
});

it('marks a non-resellable returned device as defective and detaches it', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110201');
    sellDevice($device, $warehouse->id);

    $return = makeReturn(resellable: false);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    addPayment($return, $cashbox->id, 30000);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Defective);
    $this->assertDatabaseMissing('order_item_devices', ['device_id' => $device->id]);
    expect(cashboxBalance($cashbox->id))->toBe(-30000.0);
});

it('re-applies status to in-stock when a return is switched from defective to resellable', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110205');
    sellDevice($device, $warehouse->id);

    $return = makeReturn(resellable: false);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Defective);

    // Edit: брак -> годен — Брак tozalanib, "В наличии" bo'ladi.
    $return->update(['is_resellable' => true]);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
});

it('sums multiple refund payments against the cashbox', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110202');

    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    addPayment($return, $cashbox->id, 30000);
    addPayment($return, $cashbox->id, 20000);

    expect((float) $return->fresh()->total_amount)->toBe(50000.0)
        ->and(cashboxBalance($cashbox->id))->toBe(-50000.0);
});

it('returns the money to the cashbox when the return is deleted', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110203');

    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    addPayment($return, $cashbox->id, 40000);

    expect(cashboxBalance($cashbox->id))->toBe(-40000.0);

    $return->delete();

    expect(cashboxBalance($cashbox->id))->toBe(0.0)
        ->and(DeviceReturnPayment::whereNull('deleted_at')->count())->toBe(0);
});

it('restores the same payments without duplicating them on restore', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110204');

    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    addPayment($return, $cashbox->id, 45000);

    $return->delete();
    expect(cashboxBalance($cashbox->id))->toBe(0.0);

    $return->restore();

    expect(cashboxBalance($cashbox->id))->toBe(-45000.0)
        ->and(DeviceReturnPayment::whereNull('deleted_at')->count())->toBe(1);
});
