<?php

use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Actions\RecalculateDeviceStatuses;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Order;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    mobileCurrency();
    Sanctum::actingAs(mobileUser('director'));
});

/**
 * To'liq lifecycle: приход → sotuv draft → web yakunlash → o'chirish.
 * Qurilma statusi har bosqichda buyurtma statusiga qarab qayta hisoblanadi.
 */
it('moves a device through receipt -> reserved -> sold -> released', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $barcode = '023250110125';

    // 1) ПРИХОД -> InStock
    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'barcodes' => [$barcode]]],
    ])->assertCreated();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::InStock->value]);

    // 2) Mobil sotuv draft (PROCESSING) -> Reserved
    $this->postJson('/api/mobile/v1/order', [
        'warehouse_id' => $warehouse->id,
        'items' => [['item_id' => $good->id, 'barcodes' => [$barcode]]],
    ])->assertCreated();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::Reserved->value]);

    // 3) Web buyurtmani yakunlaydi (COMPLETED) -> Sold (OrderObserver orqali)
    $order = Order::first();
    $order->update(['status' => OrderStatusesEnum::COMPLETED]);

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::Sold->value]);

    // 4) Buyurtma o'chirildi -> qurilma bo'shaydi, приходда borligi uchun InStock
    $order->delete();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::InStock->value]);
});

it('does not override a manually Defective device on recalc', function () {
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $barcode = '023250110126';

    $this->postJson('/api/mobile/v1/receipt', [
        'warehouse_id' => $warehouse->id,
        'rows' => [['item_id' => $good->id, 'barcodes' => [$barcode]]],
    ])->assertCreated();

    // Qo'lda Брак qilamiz
    Device::where('barcode', $barcode)->update(['status' => DeviceStatusEnum::Defective]);

    // Recalc (boshqa qurilma приходi) Defective'ga tegmasligi kerak
    RecalculateDeviceStatuses::run();

    $this->assertDatabaseHas('devices', ['barcode' => $barcode, 'status' => DeviceStatusEnum::Defective->value]);
});
