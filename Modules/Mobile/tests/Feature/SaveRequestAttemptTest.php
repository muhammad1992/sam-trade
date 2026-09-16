<?php

use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Exceptions;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Mobile\Models\MobileSaveRequest;
use Modules\Mobile\Models\MobileSaveRequestAttempt;
use Modules\Mobile\Services\OrderDraftService;
use Modules\Mobile\Services\ReceiptService;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;

require_once __DIR__.'/Helpers.php';

/**
 * @return array<string, mixed>
 */
function mobileSaveAttemptPayload(string $operation, int $warehouseId, int $itemId): array
{
    return [
        'request_key' => (string) Str::uuid(),
        'warehouse_id' => $warehouseId,
        'date' => '2026-09-16',
        $operation === 'receipt' ? 'rows' : 'items' => [
            ['item_id' => $itemId, 'amount' => 2, 'barcodes' => []],
        ],
    ];
}

function postMobileSaveAttempt(string $operation, string $body): TestResponse
{
    return test()->call('POST', '/api/mobile/v1/'.$operation, [], [], [], [
        'CONTENT_TYPE' => 'application/json; charset=UTF-8',
        'HTTP_ACCEPT' => 'application/json',
    ], $body);
}

beforeEach(function () {
    $this->actor = mobileUser('director');
    $this->warehouse = Warehouse::factory()->create();
    $this->good = mobileGood();
});

it('records the exact incoming body before trimming and validated field filtering', function (string $operation) {
    Sanctum::actingAs($this->actor);
    $payload = mobileSaveAttemptPayload($operation, $this->warehouse->id, $this->good->id);
    $payload['client_debug'] = ['text' => '  Сканирование: asl ma’lumot  ', 'empty' => ''];
    $payload[$operation === 'receipt' ? 'rows' : 'items'][0]['amount'] = '  2  ';
    $raw = " \n".json_encode($payload, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR)."\n ";

    $response = postMobileSaveAttempt($operation, $raw)->assertCreated();
    $attempt = MobileSaveRequestAttempt::query()->sole();

    expect($attempt->operation)->toBe($operation)
        ->and($attempt->request_key)->toBe($payload['request_key'])
        ->and((int) $attempt->created_by)->toBe($this->actor->id)
        ->and($attempt->raw_body)->toBe($raw)
        ->and($attempt->raw_body_encoding)->toBe('utf-8')
        ->and($attempt->content_type)->toBe('application/json; charset=UTF-8')
        ->and($attempt->response_status)->toBe(201)
        ->and($attempt->response_body)->toBe($response->getContent())
        ->and($attempt->exception_class)->toBeNull()
        ->and($attempt->exception_message)->toBeNull()
        ->and($attempt->completed_at)->not->toBeNull()
        ->and(MobileSaveRequest::query()->sole()->getAttributes())->not->toHaveKey('payload');
})->with(['receipt', 'order']);

it('keeps bodies rejected by validation even without a usable request key', function (string $operation, ?string $requestKey) {
    Sanctum::actingAs($this->actor);
    $payload = ['warehouse_id' => 'broken', 'client_debug' => '  original  '];
    if ($requestKey !== null) {
        $payload['request_key'] = $requestKey;
    }
    $raw = json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);

    $response = postMobileSaveAttempt($operation, $raw)->assertUnprocessable()
        ->assertJsonValidationErrors($requestKey === null ? 'warehouse_id' : 'request_key');
    $attempt = MobileSaveRequestAttempt::query()->sole();

    expect($attempt->raw_body)->toBe($raw)
        ->and($attempt->request_key)->toBeNull()
        ->and($attempt->response_status)->toBe(422)
        ->and($attempt->response_body)->toBe($response->getContent())
        ->and($attempt->exception_class)->toBe(ValidationException::class)
        ->and($attempt->exception_message)->not->toBeEmpty()
        ->and($attempt->completed_at)->not->toBeNull();
    $this->assertDatabaseCount('mobile_save_requests', 0);
})->with(['receipt', 'order'])->with([
    'invalid key' => ['not-a-uuid'],
    'missing key' => [null],
]);

it('preserves malformed JSON and non-text bytes without failing to journal the request', function (string $raw, string $encoding) {
    Sanctum::actingAs($this->actor);

    postMobileSaveAttempt('receipt', $raw)->assertUnprocessable();
    $attempt = MobileSaveRequestAttempt::query()->sole();
    $restored = $encoding === 'base64' ? base64_decode($attempt->raw_body, true) : $attempt->raw_body;

    expect($attempt->raw_body_encoding)->toBe($encoding)
        ->and($restored)->toBe($raw)
        ->and($attempt->request_key)->toBeNull()
        ->and($attempt->response_status)->toBe(422)
        ->and($attempt->completed_at)->not->toBeNull();
})->with([
    'malformed JSON' => [" \n{\"rows\": [ ", 'utf-8'],
    'invalid UTF-8' => ["{\"rows\":[\"\xFF\"]}", 'base64'],
    'literal NUL byte' => ["{\"rows\":[\"\0\"]}", 'base64'],
]);

it('keeps the original body and failure when the business transaction rolls back', function (string $operation) {
    Sanctum::actingAs($this->actor);
    $device = mobileStockDevice($this->good->id, '021250910009');
    $payload = mobileSaveAttemptPayload($operation, $this->warehouse->id, $this->good->id);
    $payload[$operation === 'receipt' ? 'rows' : 'items'][0]['barcodes'] = [$device->barcode];
    $raw = json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    $serviceClass = $operation === 'receipt' ? ReceiptService::class : OrderDraftService::class;
    $service = app($serviceClass);
    $fail = true;
    $this->mock($serviceClass)->shouldReceive('save')->twice()->andReturnUsing(
        function (array $data) use ($service, &$fail, $raw): array {
            $pending = MobileSaveRequestAttempt::query()->orderByDesc('id')->firstOrFail();
            expect($pending->raw_body)->toBe($raw)
                ->and($pending->response_status)->toBeNull()
                ->and($pending->completed_at)->toBeNull();

            $result = $service->save($data);
            if ($fail) {
                $fail = false;

                throw new RuntimeException('Failure after the document was saved.');
            }

            return $result;
        },
    );

    $response = postMobileSaveAttempt($operation, $raw)->assertServerError();
    $failedAttempt = MobileSaveRequestAttempt::query()->sole();

    expect($failedAttempt->raw_body)->toBe($raw)
        ->and($failedAttempt->response_status)->toBe(500)
        ->and($failedAttempt->response_body)->toBe($response->getContent())
        ->and($failedAttempt->exception_class)->toBe(RuntimeException::class)
        ->and($failedAttempt->exception_message)->toBe('Failure after the document was saved.')
        ->and($failedAttempt->completed_at)->not->toBeNull()
        ->and(Receipt::query()->count() + Order::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0)
        ->and(WarehouseBalance::query()->count())->toBe(0)
        ->and($device->fresh()->status)->toBe(DeviceStatusEnum::InStock);
    $this->assertDatabaseCount('mobile_save_requests', 0);

    postMobileSaveAttempt($operation, $raw)->assertCreated();

    expect(MobileSaveRequestAttempt::query()->orderBy('id')->pluck('response_status')->all())->toBe([500, 201])
        ->and($failedAttempt->fresh()->raw_body)->toBe($raw)
        ->and($failedAttempt->fresh()->exception_message)->toBe('Failure after the document was saved.')
        ->and(Receipt::query()->count() + Order::query()->count())->toBe(1);
    $this->assertDatabaseCount('mobile_save_requests', 1);
})->with(['receipt', 'order']);

it('journals retries and conflicting bodies separately without duplicating the document', function (string $operation) {
    Sanctum::actingAs($this->actor);
    $payload = mobileSaveAttemptPayload($operation, $this->warehouse->id, $this->good->id);
    $original = json_encode($payload, JSON_THROW_ON_ERROR);
    $retry = "\n".json_encode($payload, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
    $payload[$operation === 'receipt' ? 'rows' : 'items'][0]['amount'] = 3;
    $changed = json_encode($payload, JSON_THROW_ON_ERROR);

    $saved = postMobileSaveAttempt($operation, $original)->assertCreated()->json();
    postMobileSaveAttempt($operation, $retry)->assertCreated()->assertExactJson($saved);
    postMobileSaveAttempt($operation, $changed)->assertUnprocessable()->assertJsonValidationErrors('request_key');
    $attempts = MobileSaveRequestAttempt::query()->orderBy('id')->get();

    expect($attempts->pluck('raw_body')->all())->toBe([$original, $retry, $changed])
        ->and($attempts->pluck('response_status')->all())->toBe([201, 201, 422])
        ->and($attempts->pluck('request_key')->unique()->all())->toBe([$payload['request_key']])
        ->and(Receipt::query()->count() + Order::query()->count())->toBe(1);
    $this->assertDatabaseCount('mobile_save_requests', 1);
})->with(['receipt', 'order']);

it('stores a body larger than one megabyte without truncation', function () {
    Sanctum::actingAs($this->actor);
    $payload = mobileSaveAttemptPayload('receipt', $this->warehouse->id, $this->good->id);
    $payload['client_debug'] = str_repeat('original-data-', 85000);
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);

    postMobileSaveAttempt('receipt', $raw)->assertCreated();
    $attempt = MobileSaveRequestAttempt::query()->sole();

    expect(strlen($raw))->toBeGreaterThan(1024 * 1024)
        ->and($attempt->raw_body)->toBe($raw)
        ->and($attempt->raw_body_encoding)->toBe('utf-8');
});

it('stops before saving the document when the incoming body cannot be journaled', function () {
    Sanctum::actingAs($this->actor);
    Exceptions::fake([QueryException::class]);
    $payload = mobileSaveAttemptPayload('receipt', $this->warehouse->id, $this->good->id);
    $failure = new QueryException('pgsql', 'simulated attempt insert', [], new RuntimeException('Journal insert failed.'));
    $event = 'eloquent.creating: '.MobileSaveRequestAttempt::class;
    Event::listen($event, function () use ($failure): void {
        throw $failure;
    });
    $this->mock(ReceiptService::class)->shouldNotReceive('save');

    try {
        postMobileSaveAttempt('receipt', json_encode($payload, JSON_THROW_ON_ERROR))->assertServerError();
    } finally {
        Event::forget($event);
    }

    Exceptions::assertReported(fn (QueryException $exception): bool => $exception === $failure);
    $this->assertDatabaseCount('mobile_save_request_attempts', 0);
    $this->assertDatabaseCount('mobile_save_requests', 0);
    $this->assertDatabaseCount('receipts', 0);
    $this->assertDatabaseCount('orders', 0);
});

it('reports journal completion failure while preserving a successful legacy save response', function () {
    Sanctum::actingAs($this->actor);
    Exceptions::fake([QueryException::class]);
    $payload = mobileSaveAttemptPayload('receipt', $this->warehouse->id, $this->good->id);
    unset($payload['request_key']);
    $raw = json_encode($payload, JSON_THROW_ON_ERROR);
    $failure = new QueryException('pgsql', 'simulated attempt update', [], new RuntimeException('Journal completion failed.'));
    $event = 'eloquent.updating: '.MobileSaveRequestAttempt::class;
    Event::listen($event, function () use ($failure): void {
        throw $failure;
    });

    try {
        postMobileSaveAttempt('receipt', $raw)->assertCreated();
    } finally {
        Event::forget($event);
    }

    $attempt = MobileSaveRequestAttempt::query()->sole();
    expect($attempt->raw_body)->toBe($raw)
        ->and($attempt->request_key)->toBeNull()
        ->and($attempt->response_status)->toBeNull()
        ->and($attempt->completed_at)->toBeNull();
    Exceptions::assertReported(fn (QueryException $exception): bool => $exception === $failure);
    $this->assertDatabaseCount('mobile_save_requests', 0);
    $this->assertDatabaseCount('receipts', 1);
});

it('does not journal requests that fail mobile authentication or access checks', function (bool $authenticated) {
    if ($authenticated) {
        Sanctum::actingAs(mobileUser('seller'));
    }

    postMobileSaveAttempt('receipt', '{"client_debug":"rejected before capture"}')
        ->assertStatus($authenticated ? 403 : 401);

    $this->assertDatabaseCount('mobile_save_request_attempts', 0);
})->with([false, true]);
