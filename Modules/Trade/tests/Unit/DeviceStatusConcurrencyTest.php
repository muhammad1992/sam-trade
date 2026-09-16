<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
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

it('serializes concurrent registration of the same barcode and chains both receipt batches', function (): void {
    mobileCurrency();
    $good = GoodFactory::new()->make();
    $good->id = 11;
    $good->save();
    $package = DevicePackage::create(['barcode' => 'C-CONCURRENT', 'model_id' => $good->id]);
    $firstSource = StockConfirmation::factory()->create();
    $secondSource = StockConfirmation::factory()->create();
    $barcode = '023260987654';
    $bootstrap = var_export(base_path('bootstrap/app.php'), true);
    $autoload = var_export(base_path('vendor/autoload.php'), true);
    $code = 'require '.$autoload.'; $app = require '.$bootstrap.';'
        .'$app->make(Illuminate\\Contracts\\Console\\Kernel::class)->bootstrap();'
        .'$source = Modules\\Trade\\Models\\StockConfirmation::findOrFail((int) $argv[1]);'
        .'Illuminate\\Support\\Facades\\DB::connection()->beforeExecuting(function ($query) {'
        .'if (str_starts_with($query, \'insert into "devices"\')) { echo "inserting\\n"; flush(); }'
        .'});'
        .'app(Modules\\Trade\\Services\\DeviceStatusService::class)->receiveBatch([$argv[2] => null], (int) $argv[3], $source, "second");'
        .'echo "received\\n";';
    $database = config('database.connections.pgsql');
    $process = new Process([PHP_BINARY, '-r', $code, (string) $secondSource->id, $barcode, (string) $good->id], base_path(), [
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
        app(DeviceStatusService::class)->receiveBatch([$barcode => $package->id], $good->id, $firstSource, 'first');
        $process->start();
        expect($process->waitUntil(fn ($type, $output): bool => str_contains($output, 'inserting')))->toBeTrue();
        DB::commit();
        $process->wait();

        expect($process->isSuccessful())->toBeTrue($process->getErrorOutput())
            ->and($process->getOutput())->toContain('received');
        $device = Device::query()->with('currentStatusOperation.previousOperation')->sole();
        $latest = $device->currentStatusOperation;

        expect($device->status)->toBe(DeviceStatusEnum::InStock)
            ->and($device->device_package_id)->toBe($package->id)
            ->and($latest->source_id)->toBe($secondSource->id)
            ->and($latest->previousOperation->source_id)->toBe($firstSource->id)
            ->and($latest->before_state)->toBe($latest->previousOperation->after_state)
            ->and(DeviceStatusOperation::query()->where('operation_type', 'legacy_baseline')->count())->toBe(1)
            ->and(DeviceStatusOperation::query()->where('operation_type', 'receipt')->count())->toBe(2);
    } finally {
        if (DB::transactionLevel() > 0) {
            DB::rollBack();
        }
        $process->stop(1);
    }
});
