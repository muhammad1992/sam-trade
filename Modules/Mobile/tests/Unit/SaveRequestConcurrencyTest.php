<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Str;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Mobile\Models\MobileSaveRequest;
use Modules\Mobile\Services\OrderDraftService;
use Modules\Mobile\Services\ReceiptService;
use Modules\Mobile\Services\SaveRequestService;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class, DatabaseTruncation::class);

require_once __DIR__.'/../Feature/Helpers.php';

afterEach(function (): void {
    $this->truncateTablesForAllConnections();
});

it('replays the committed result when concurrent requests claim the same key', function (string $operation) {
    $actor = mobileUser('director');
    auth()->login($actor);
    $warehouse = Warehouse::factory()->create();
    $good = mobileGood();
    $device = mobileStockDevice($good->id, '021250910002');
    $data = [
        'request_key' => (string) Str::uuid(),
        'warehouse_id' => $warehouse->id,
        'date' => '2026-09-16',
        $operation === 'receipt' ? 'rows' : 'items' => [
            ['item_id' => $good->id, 'amount' => 1, 'barcodes' => [$device->barcode]],
        ],
    ];
    $bootstrap = var_export(base_path('bootstrap/app.php'), true);
    $autoload = var_export(base_path('vendor/autoload.php'), true);
    $code = 'require '.$autoload.'; $app = require '.$bootstrap.';'
        .'$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();'
        .'$actor = App\\Models\\User::findOrFail((int) $argv[1]);'
        .'$data = json_decode($argv[3], true, 512, JSON_THROW_ON_ERROR);'
        .'Illuminate\\Support\\Facades\\DB::connection()->beforeExecuting(function ($query) {'
        .'if (str_starts_with($query, \'insert into "mobile_save_requests"\')) { echo "inserting\\n"; flush(); }'
        .'});'
        .'$result = app(Modules\\Mobile\\Services\\SaveRequestService::class)->execute($argv[2], $data, $actor, '
        .'fn () => throw new RuntimeException("Duplicate save callback must not run."));'
        .'echo "result:".json_encode($result, JSON_THROW_ON_ERROR)."\\n";';
    $database = config('database.connections.pgsql');
    $process = new Process([PHP_BINARY, '-r', $code, (string) $actor->id, $operation, json_encode($data, JSON_THROW_ON_ERROR)], base_path(), [
        'APP_ENV' => 'testing',
        'DB_CONNECTION' => 'pgsql',
        'DB_HOST' => $database['host'],
        'DB_PORT' => (string) $database['port'],
        'DB_DATABASE' => $database['database'],
        'DB_USERNAME' => $database['username'],
        'DB_PASSWORD' => $database['password'] ?? '',
        'CACHE_STORE' => 'array',
        'SESSION_DRIVER' => 'array',
        'QUEUE_CONNECTION' => 'sync',
    ]);
    $process->setTimeout(15);

    try {
        $result = app(SaveRequestService::class)->execute($operation, $data, $actor, function () use ($operation, $data, $process): array {
            $service = app($operation === 'receipt' ? ReceiptService::class : OrderDraftService::class);
            $result = $service->save($data);
            $process->start();
            expect($process->waitUntil(fn ($type, $output): bool => str_contains($output, 'inserting')))->toBeTrue();

            return $result;
        });
        $process->wait();
        $storedPayload = $data;
        unset($storedPayload['request_key']);

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput())
            ->and($process->getOutput())->toContain('result:'.json_encode($result, JSON_THROW_ON_ERROR))
            ->and(MobileSaveRequest::query()->count())->toBe(1)
            ->and(MobileSaveRequest::query()->sole()->payload_hash)->toBe(hash('sha256', json_encode($storedPayload, JSON_THROW_ON_ERROR)))
            ->and(MobileSaveRequest::query()->sole()->getAttributes())->not->toHaveKey('payload')
            ->and(Receipt::query()->count() + Order::query()->count())->toBe(1)
            ->and(DeviceStatusOperation::query()->where('operation_type', $operation === 'receipt' ? 'receipt' : 'reservation')->count())->toBe(1);
    } finally {
        $process->stop(1);
    }
})->with(['receipt', 'order']);
