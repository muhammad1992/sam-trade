<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxBalance;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Inventory\Services\WriteOffService;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceReturnPayment;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Modules\Trade\Services\DeviceReturnService;
use Modules\Trade\Services\DeviceStatusService;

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
        'status' => DeviceStatusEnum::Pending,
    ]);

    $receipt->devices()->attach($device->id);
    app(DeviceStatusService::class)->receive($device, $receipt, 'test-receipt:'.$receipt->id);

    return $device->refresh();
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
        'status' => OrderStatusesEnum::PROCESSING,
    ]);

    $item = $order->items()->create([
        'item_id' => $device->model_id,
        'amount' => 1,
        'price' => 2000,
        'warehouse_id' => $warehouseId,
    ]);

    $item->devices()->attach($device->id);
    app(DeviceStatusService::class)->reserve($device, $order, 'test-reserve:'.$order->id);
    $order->update(['status' => OrderStatusesEnum::COMPLETED]);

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

it('cancels a receipt while retaining its device history', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250110210');
    $receipt = $device->receipts()->firstOrFail();

    $receipt->delete();

    $this->assertSoftDeleted($receipt);
    $this->assertDatabaseHas('receipt_devices', ['receipt_id' => $receipt->id]);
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
    $this->assertDatabaseHas('order_item_devices', ['device_id' => $device->id]);

    // Pul device_return_payments orqali kassadan ayrildi
    $this->assertDatabaseHas('device_return_payments', [
        'device_return_id' => $return->id,
        'cashbox_id' => $cashbox->id,
        'amount' => 50000,
    ]);
    expect(cashboxBalance($cashbox->id))->toBe(-50000.0);
});

it('marks a non-resellable returned device as defective and retains its sale history', function () {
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
    $this->assertDatabaseHas('order_item_devices', ['device_id' => $device->id]);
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

it('returns a known device from every status without requiring a receipt', function (DeviceStatusEnum $initialStatus, bool $resellable) {
    $good = returnGood();
    $device = Device::query()->create([
        'barcode' => '023250119100',
        'factory_number' => '023250119100',
        'model_id' => $good->id,
        'status' => $initialStatus,
    ]);
    $return = makeReturn($resellable);
    $return->devices()->attach($device->id);

    app(DeviceReturnService::class)->applyDeviceStatuses($return);

    expect($device->fresh()->status)->toBe($resellable ? DeviceStatusEnum::InStock : DeviceStatusEnum::Defective);
    $return->delete();
    expect($device->fresh()->status)->toBe($initialStatus);
})->with(DeviceStatusEnum::cases())->with([true, false]);

it('restores the previous sale owner when a return is cancelled', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250119101');
    $order = sellDevice($device, $warehouse->id);
    $return = makeReturn(true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);

    $return->delete();

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($device->fresh()->active_order_id)->toBe($order->id);
    $this->assertDatabaseHas('order_item_devices', ['device_id' => $device->id]);
});

it('keeps a later resale and refund intact when cancelling the old return is blocked', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250119102');
    sellDevice($device, $warehouse->id);
    $return = makeReturn(true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    addPayment($return, $cashbox->id, 50000);
    $laterOrder = sellDevice($device->refresh(), $warehouse->id);

    expect(fn () => $return->delete())->toThrow(ValidationException::class);

    expect($return->fresh()->trashed())->toBeFalse()
        ->and($return->payments()->count())->toBe(1)
        ->and(cashboxBalance($cashbox->id))->toBe(-50000.0)
        ->and($device->fresh()->active_order_id)->toBe($laterOrder->id)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::Sold);
});

it('does not replay a historical return when only its note changes', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250119103');
    $return = makeReturn(true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    $laterOrder = sellDevice($device->refresh(), $warehouse->id);
    $historyCount = $device->statusOperations()->count();

    $return->update(['note' => 'Уточнили комментарий']);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($device->fresh()->active_order_id)->toBe($laterOrder->id)
        ->and($device->statusOperations()->count())->toBe($historyCount);
});

it('lists refund payments in the cashbox expenses with their cashbox', function () {
    $office = Cashbox::create(['name' => 'Офис Накт']);
    $card = Cashbox::create(['name' => 'Пластик (Офис)']);

    $return = makeReturn(resellable: true);
    addPayment($return, $card->id, 950000);
    addPayment($return, $office->id, 1550000);

    $today = now()->format('Y-m-d');
    $rows = DB::table(DB::raw('('.Cashbox::expensesQuery($today, $today)->toRawSql().') as sub'))
        ->where('source', 'device_return_payments')
        ->orderBy('amount')
        ->get();

    expect($rows)->toHaveCount(2)
        ->and((int) $rows[0]->cashbox_id)->toBe($card->id)
        ->and((float) $rows[0]->amount)->toBe(950000.0)
        ->and((int) $rows[1]->cashbox_id)->toBe($office->id)
        ->and($rows[1]->item_id)->toBe((string) $return->id)
        ->and($rows[1]->note)->toBe('Возврат: Аноним');

    $officeOnly = DB::table(DB::raw('('.Cashbox::expensesQuery($today, $today, $office->id)->toRawSql().') as sub'))
        ->where('source', 'device_return_payments')
        ->pluck('amount');

    expect($officeOnly->map(fn ($amount): float => (float) $amount)->all())->toBe([1550000.0]);
});

function returnStockBalance(int $warehouseId, int $goodId): float
{
    return (float) WarehouseBalance::query()
        ->where('warehouse_id', $warehouseId)
        ->where('item_id', $goodId)
        ->orderByDesc('date')
        ->value('amount');
}

it('puts a sold device back into the warehouse balance only while its return is resellable', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250119110');
    sellDevice($device, $warehouse->id);
    expect(returnStockBalance($warehouse->id, $good->id))->toBe(0.0);

    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    expect(returnStockBalance($warehouse->id, $good->id))->toBe(1.0);

    $return->update(['is_resellable' => false]);
    expect(returnStockBalance($warehouse->id, $good->id))->toBe(0.0);

    $return->update(['is_resellable' => true]);
    expect(returnStockBalance($warehouse->id, $good->id))->toBe(1.0);

    $return->delete();
    expect(returnStockBalance($warehouse->id, $good->id))->toBe(0.0);

    $return->restore();
    expect(returnStockBalance($warehouse->id, $good->id))->toBe(1.0);

    sellDevice($device->refresh(), $warehouse->id);
    expect(returnStockBalance($warehouse->id, $good->id))->toBe(0.0);
});

it('does not add a returned device that was never deducted from stock', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250119111');

    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);

    expect(returnStockBalance($warehouse->id, $good->id))->toBe(1.0);
});

it('moves the returned quantity when the return date changes', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250119112');
    sellDevice($device, $warehouse->id);
    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);

    $return->update(['date' => now()->addDay()->format('Y-m-d')]);

    $balances = WarehouseBalance::query()->where('item_id', $good->id)->orderBy('date')->pluck('amount');
    expect($balances->map(fn ($amount): float => (float) $amount)->all())->toBe([0.0, 1.0]);
});

it('deducts stock when a resellable returned device is later damaged and written off', function () {
    $warehouse = Warehouse::factory()->create();
    $good = returnGood();
    $device = returnStockDevice($warehouse->id, $good->id, '023250119113');
    sellDevice($device, $warehouse->id);
    $return = makeReturn(resellable: true);
    $return->devices()->attach($device->id);
    app(DeviceReturnService::class)->applyDeviceStatuses($return);
    app(DeviceStatusService::class)->adjust($device->refresh(), DeviceStatusEnum::Defective, $device, 'damaged');

    app(WriteOffService::class)->create(
        ['date' => now()->format('Y-m-d'), 'warehouse_id' => $warehouse->id, 'note' => null],
        [$device->id],
        [],
    );

    expect(returnStockBalance($warehouse->id, $good->id))->toBe(0.0);
});
