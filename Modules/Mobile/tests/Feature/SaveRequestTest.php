<?php

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Mobile\Models\MobileSaveRequest;
use Modules\Mobile\Services\OrderDraftService;
use Modules\Mobile\Services\ReceiptService;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;

require_once __DIR__.'/Helpers.php';

/**
 * @param  list<string>  $barcodes
 * @return array<string, mixed>
 */
function mobileSaveRequestPayload(string $operation, int $warehouseId, int $itemId, array $barcodes = []): array
{
    return [
        'warehouse_id' => $warehouseId,
        'date' => '2026-09-16',
        $operation === 'receipt' ? 'rows' : 'items' => [
            ['item_id' => $itemId, 'amount' => 2, 'barcodes' => $barcodes],
        ],
    ];
}

beforeEach(function () {
    Sanctum::actingAs(mobileUser('director'));
    $this->warehouse = Warehouse::factory()->create();
    $this->good = mobileGood(['price' => 2000, 'currency_id' => Currency::UZS_ID]);
    $this->device = mobileStockDevice($this->good->id, '021250910001');
});

it('stores only the payload hash and result in the retry ledger', function (string $operation) {
    $data = mobileSaveRequestPayload($operation, $this->warehouse->id, $this->good->id, [$this->device->barcode]);
    if ($operation === 'receipt') {
        $data['rows'][0]['package_barcode'] = 'C-SAVED-PAYLOAD';
    } else {
        $data['customer_id'] = null;
        $data['note'] = 'Сканирование: 2 dona';
    }
    $payload = [...$data, 'request_key' => (string) Str::uuid(), 'client_debug' => 'not validated'];
    $saved = $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->json();
    $request = MobileSaveRequest::query()->sole();

    expect(Schema::hasColumn('mobile_save_requests', 'payload'))->toBeFalse()
        ->and($request->getAttributes())->not->toHaveKey('payload')
        ->and($request->payload_hash)->toMatch('/^[a-f0-9]{64}$/')
        ->and($request->request_key)->toBe($payload['request_key']);

    $payload['client_debug'] = 'different ignored field';
    $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->assertExactJson($saved);
    $payload[$operation === 'receipt' ? 'rows' : 'items'][0]['amount'] = 3;
    $this->postJson('/api/mobile/v1/'.$operation, $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('request_key');

    expect($request->fresh()->payload_hash)->toBe($request->payload_hash)
        ->and($request->fresh()->result)->toBe($request->result);
    $this->assertDatabaseCount('mobile_save_requests', 1);
})->with(['receipt', 'order']);

it('preserves existing retry records when the duplicate payload column is dropped', function (string $operation) {
    $payload = [
        ...mobileSaveRequestPayload($operation, $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => (string) Str::uuid(),
    ];
    $saved = $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->json();
    $request = MobileSaveRequest::query()->sole();
    $migration = require module_path('Mobile', 'database/migrations/2026_09_16_172422_drop_payload_from_mobile_save_requests_table.php');
    $migration->down();
    DB::table('mobile_save_requests')->where('id', $request->id)->update([
        'payload' => json_encode($payload, JSON_THROW_ON_ERROR),
    ]);
    $migration->up();

    $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->assertExactJson($saved);

    expect(Schema::hasColumn('mobile_save_requests', 'payload'))->toBeFalse()
        ->and($request->fresh()->getAttributes())->toBe($request->getAttributes())
        ->and(Receipt::query()->count() + Order::query()->count())->toBe(1);
    $this->assertDatabaseCount('mobile_save_requests', 1);
})->with(['receipt', 'order']);

it('replays a saved receipt without adding stock or overwriting a later reservation', function () {
    $payload = [
        ...mobileSaveRequestPayload('receipt', $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => (string) Str::uuid(),
    ];
    $saved = $this->postJson('/api/mobile/v1/receipt', $payload)
        ->assertCreated()->assertJsonPath('data.device_count', 1)->json();

    $orderId = $this->postJson('/api/mobile/v1/order',
        mobileSaveRequestPayload('order', $this->warehouse->id, $this->good->id, [$this->device->barcode]),
    )->assertCreated()->json('data.order_id');
    $operationCount = DeviceStatusOperation::query()->count();
    $balance = WarehouseBalance::query()->sole();

    $this->postJson('/api/mobile/v1/receipt', $payload)->assertCreated()->assertExactJson($saved);

    expect(Receipt::query()->count())->toBe(1)
        ->and(Receipt::query()->sole()->devices()->count())->toBe(1)
        ->and(DeviceStatusOperation::query()->count())->toBe($operationCount)
        ->and($this->device->fresh()->status)->toBe(DeviceStatusEnum::Reserved)
        ->and((int) $this->device->fresh()->active_order_id)->toBe($orderId)
        ->and(WarehouseBalance::query()->sole()->id)->toBe($balance->id)
        ->and((float) WarehouseBalance::query()->sole()->amount)->toBe(2.0);
});

it('replays the original order response after its devices become reserved and catalog prices change', function () {
    $payload = [
        ...mobileSaveRequestPayload('order', $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => (string) Str::uuid(),
    ];
    $saved = $this->postJson('/api/mobile/v1/order', $payload)
        ->assertCreated()->assertJsonPath('data.total_amount', 4000)->json();
    $operationCount = DeviceStatusOperation::query()->count();
    $this->good->update(['price' => 9000]);

    $this->postJson('/api/mobile/v1/order', $payload)->assertCreated()->assertExactJson($saved);

    expect(Order::query()->count())->toBe(1)
        ->and(Order::query()->sole()->items()->count())->toBe(1)
        ->and(Order::query()->sole()->items()->sole()->devices()->count())->toBe(1)
        ->and(DeviceStatusOperation::query()->count())->toBe($operationCount)
        ->and($this->device->fresh()->status)->toBe(DeviceStatusEnum::Reserved)
        ->and((int) $this->device->fresh()->active_order_id)->toBe($saved['data']['order_id']);
    $this->assertDatabaseCount('mobile_save_requests', 1);
    $this->assertDatabaseHas('mobile_save_requests', [
        'operation' => 'order',
        'request_key' => $payload['request_key'],
        'created_by' => auth()->id(),
    ]);
});

it('rejects a changed payload for a saved request key without changing the original result', function (string $operation) {
    $payload = [
        ...mobileSaveRequestPayload($operation, $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => (string) Str::uuid(),
    ];
    $saved = $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->json();
    $changed = $payload;
    $changed[$operation === 'receipt' ? 'rows' : 'items'][0]['amount'] = 3;
    $operationCount = DeviceStatusOperation::query()->count();

    $this->postJson('/api/mobile/v1/'.$operation, $changed)
        ->assertUnprocessable()->assertJsonValidationErrors('request_key');
    $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->assertExactJson($saved);

    expect(Receipt::query()->count() + Order::query()->count())->toBe(1)
        ->and(DeviceStatusOperation::query()->count())->toBe($operationCount);
    $this->assertDatabaseCount('mobile_save_requests', 1);
})->with(['receipt', 'order']);

it('does not disclose or replay another users saved result', function (string $operation) {
    $payload = [
        ...mobileSaveRequestPayload($operation, $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => (string) Str::uuid(),
    ];
    $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated();
    $operationCount = DeviceStatusOperation::query()->count();
    Sanctum::actingAs(mobileUser('director'));

    $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertForbidden();

    expect(Receipt::query()->count() + Order::query()->count())->toBe(1)
        ->and(DeviceStatusOperation::query()->count())->toBe($operationCount);
    $this->assertDatabaseCount('mobile_save_requests', 1);
})->with(['receipt', 'order']);

it('requires a valid UUID when a save request key is supplied', function (string $operation) {
    $payload = [
        ...mobileSaveRequestPayload($operation, $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => 'not-a-uuid',
    ];

    $this->postJson('/api/mobile/v1/'.$operation, $payload)
        ->assertUnprocessable()->assertJsonValidationErrors('request_key');

    expect(Receipt::query()->count())->toBe(0)
        ->and(Order::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0)
        ->and($this->device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseCount('mobile_save_requests', 0);
})->with(['receipt', 'order']);

it('preserves legacy saves with an omitted or null request key', function (string $operation, bool $nullKey) {
    $payload = mobileSaveRequestPayload($operation, $this->warehouse->id, $this->good->id);
    if ($nullKey) {
        $payload['request_key'] = null;
    }

    $first = $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->json('data');
    $second = $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertCreated()->json('data');

    expect($second)->not->toBe($first)
        ->and(Receipt::query()->count() + Order::query()->count())->toBe(2)
        ->and(DeviceStatusOperation::query()->count())->toBe(0);
    $this->assertDatabaseCount('mobile_save_requests', 0);

    if ($operation === 'receipt') {
        expect((float) WarehouseBalance::query()->sole()->amount)->toBe(4.0);
    }
})->with([
    'receipt without key' => ['receipt', false],
    'receipt with null key' => ['receipt', true],
    'order without key' => ['order', false],
    'order with null key' => ['order', true],
]);

it('rolls back the result and document together so a failed request key can be retried', function (string $operation) {
    $payload = [
        ...mobileSaveRequestPayload($operation, $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => (string) Str::uuid(),
    ];
    $serviceClass = $operation === 'receipt' ? ReceiptService::class : OrderDraftService::class;
    $service = app($serviceClass);
    $fail = true;
    $this->mock($serviceClass)->shouldReceive('save')->twice()->andReturnUsing(
        function (array $data) use ($service, &$fail): array {
            $result = $service->save($data);
            if ($fail) {
                $fail = false;

                throw new RuntimeException('Storage failed after saving the document.');
            }

            return $result;
        },
    );

    $this->postJson('/api/mobile/v1/'.$operation, $payload)->assertServerError();

    expect(Receipt::query()->count())->toBe(0)
        ->and(Order::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0)
        ->and(WarehouseBalance::query()->count())->toBe(0)
        ->and($this->device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseCount('mobile_save_requests', 0);
    $this->assertDatabaseCount('receipt_devices', 0);
    $this->assertDatabaseCount('order_items', 0);

    $this->postJson('/api/mobile/v1/'.$operation, $payload)
        ->assertCreated()->assertJsonPath('data.device_count', 1);

    expect(Receipt::query()->count() + Order::query()->count())->toBe(1)
        ->and(DeviceStatusOperation::query()
            ->where('operation_type', $operation === 'receipt' ? 'receipt' : 'reservation')->count())->toBe(1);
    expect(MobileSaveRequest::query()->sole()->getAttributes())->not->toHaveKey('payload');
    $this->assertDatabaseCount('mobile_save_requests', 1);
})->with(['receipt', 'order']);

it('scopes a request key independently to the receipt and order endpoints', function () {
    $requestKey = (string) Str::uuid();
    $receiptPayload = [
        ...mobileSaveRequestPayload('receipt', $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => $requestKey,
    ];
    $orderPayload = [
        ...mobileSaveRequestPayload('order', $this->warehouse->id, $this->good->id, [$this->device->barcode]),
        'request_key' => $requestKey,
    ];

    $receipt = $this->postJson('/api/mobile/v1/receipt', $receiptPayload)->assertCreated()->json();
    $order = $this->postJson('/api/mobile/v1/order', $orderPayload)->assertCreated()->json();
    $this->postJson('/api/mobile/v1/receipt', $receiptPayload)->assertCreated()->assertExactJson($receipt);
    $this->postJson('/api/mobile/v1/order', $orderPayload)->assertCreated()->assertExactJson($order);

    expect(Receipt::query()->count())->toBe(1)
        ->and(Order::query()->count())->toBe(1)
        ->and($this->device->fresh()->status)->toBe(DeviceStatusEnum::Reserved);
    $this->assertDatabaseCount('mobile_save_requests', 2);
});
