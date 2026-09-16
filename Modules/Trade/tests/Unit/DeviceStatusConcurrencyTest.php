<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Services\DeviceStatusService;
use Symfony\Component\Process\Process;
use Tests\TestCase;

uses(TestCase::class, DatabaseTruncation::class);

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

afterEach(function (): void {
    $this->truncateTablesForAllConnections();
});

it('serializes a competing sale behind the committed device operation', function (bool $firstIsConfirmation) {
    mobileCurrency();
    $device = Device::factory()->create(['status' => DeviceStatusEnum::InStock]);
    $orders = [];
    foreach (range(1, 2) as $index) {
        $orders[] = Order::withoutEvents(fn () => Order::create([
            'date' => now()->toDateString(),
            'warehouse_id' => Warehouse::factory()->create()->id,
            'status' => OrderStatusesEnum::PROCESSING,
        ]));
    }
    $confirmation = StockConfirmation::factory()->create();
    $bootstrap = var_export(base_path('bootstrap/app.php'), true);
    $autoload = var_export(base_path('vendor/autoload.php'), true);
    $code = 'require '.$autoload.'; $app = require '.$bootstrap.'; $app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();'
        .'$device = Modules\\Trade\\Models\\Device::findOrFail((int) $argv[1]);'
        .'$order = Modules\\Trade\\Models\\Order::findOrFail((int) $argv[2]);'
        .'echo "ready\n"; flush();'
        .'try { app(Modules\\Trade\\Services\\DeviceStatusService::class)->reserve($device, $order, "concurrent"); echo "reserved\n"; }'
        .'catch (Illuminate\\Validation\\ValidationException $exception) { echo "rejected\n"; }';
    $database = config('database.connections.pgsql');
    $process = new Process([PHP_BINARY, '-r', $code, (string) $device->id, (string) $orders[1]->id], base_path(), [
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

    DB::beginTransaction();
    try {
        $statuses = app(DeviceStatusService::class);
        if ($firstIsConfirmation) {
            $statuses->confirm($device, $confirmation, 'scan');
        } else {
            $statuses->reserve($device, $orders[0], 'first');
        }
        $process->start();
        expect($process->waitUntil(fn ($type, $output): bool => str_contains($output, 'ready')))->toBeTrue();
        DB::commit();
        $process->wait();
        expect($process->isSuccessful())->toBeTrue()
            ->and($process->getOutput())->toContain($firstIsConfirmation ? 'reserved' : 'rejected');
        $device->refresh();
        expect($device->status)->toBe(DeviceStatusEnum::Reserved)
            ->and($device->active_order_id)->toBe($orders[$firstIsConfirmation ? 1 : 0]->id)
            ->and($device->statusOperations()->where('operation_type', 'reservation')->count())->toBe(1);
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $process->stop(1);
    }
})->with([false, true]);
