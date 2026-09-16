<?php

use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Mobile\Services\ReceiptService;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;

require_once __DIR__.'/Helpers.php';

it('saves boxes with a bounded number of database queries', function (int $boxCount, int $devicesPerBox, string $mode): void {
    $warehouse = Warehouse::factory()->create();
    mobileCurrency();
    $good = GoodFactory::new()->make();
    $good->id = 11;
    $good->save();
    $deviceCount = $boxCount * $devicesPerBox;
    $factory = Device::factory()->count($deviceCount)->state(['model_id' => $good->id]);
    $devices = $mode === 'registered' ? $factory->create() : $factory->make();
    $rows = $devices->chunk($devicesPerBox)->values()->map(fn ($box, int $index): array => [
        'item_id' => $good->id,
        'amount' => $box->count(),
        'package_barcode' => 'C-PERFORMANCE-'.$index,
        'barcodes' => $box->pluck('barcode')->all(),
    ])->all();
    if ($mode === 'http') {
        Sanctum::actingAs(mobileUser());
    }

    $metrics = ['mode' => $mode, 'boxes' => $boxCount, 'queries' => 0, 'package_lookups' => 0, 'pivot_reads' => 0, 'pivot_writes' => 0, 'sql_ms' => 0.0];
    $recording = true;

    DB::listen(function (QueryExecuted $query) use (&$metrics, &$recording): void {
        if (! $recording) {
            return;
        }

        $sql = strtolower($query->sql);
        $metrics['queries']++;
        $metrics['sql_ms'] += $query->time;

        if (str_starts_with($sql, 'select') && str_contains($sql, '"device_packages"') && str_contains($sql, '"barcode" =')) {
            $metrics['package_lookups']++;
        }

        if (str_contains($sql, '"receipt_devices"')) {
            $metrics['pivot_reads'] += (int) str_starts_with($sql, 'select');
            $metrics['pivot_writes'] += (int) str_starts_with($sql, 'insert');
        }
    });

    $started = hrtime(true);

    try {
        $data = ['warehouse_id' => $warehouse->id, 'rows' => $rows];
        $result = $mode === 'http'
            ? $this->postJson('/api/mobile/v1/receipt', [...$data, 'request_key' => (string) Str::uuid()])->assertCreated()->json('data')
            : app(ReceiptService::class)->save($data);
    } finally {
        $recording = false;
        $metrics['elapsed_ms'] = round((hrtime(true) - $started) / 1_000_000, 2);
    }

    if (getenv('RECEIPT_BENCHMARK')) {
        fwrite(STDOUT, PHP_EOL.'Receipt benchmark: '.json_encode($metrics).PHP_EOL);
    }

    $receipt = Receipt::query()->sole();

    expect($result)->toBe(['receipt_ids' => [$receipt->id], 'device_count' => $deviceCount, 'package_count' => $boxCount])
        ->and((int) $receipt->amount)->toBe($deviceCount)
        ->and($receipt->devices()->count())->toBe($deviceCount)
        ->and(DevicePackage::query()->count())->toBe($boxCount)
        ->and(Device::query()->where('status', DeviceStatusEnum::InStock)->whereNotNull('device_package_id')->count())->toBe($deviceCount)
        ->and(DeviceStatusOperation::query()->where('operation_type', 'legacy_baseline')->count())->toBe($deviceCount)
        ->and(DeviceStatusOperation::query()->where('operation_type', 'receipt')->count())->toBe($deviceCount)
        ->and((int) WarehouseBalance::query()->sole()->amount)->toBe($deviceCount);

    $this->assertLessThanOrEqual($boxCount, $metrics['package_lookups'], json_encode($metrics));
    $this->assertLessThanOrEqual(1, $metrics['pivot_reads'], json_encode($metrics));
    $this->assertLessThanOrEqual(5, $metrics['pivot_writes'], json_encode($metrics));
    $this->assertLessThanOrEqual(40 + $boxCount * ($mode === 'http' ? 5 : 3) + (int) ceil($deviceCount / 500) * 10, $metrics['queries'], json_encode($metrics));
})->with([
    'small batch' => [3, 4, 'registered'],
    '120 existing boxes' => [120, 10, 'registered'],
    '120 new boxes' => [120, 10, 'new'],
    '120 new boxes through the API' => [120, 10, 'http'],
]);

it('rolls back earlier item groups when the same box is used for a different good', function (): void {
    $warehouse = Warehouse::factory()->create();
    $firstGood = mobileGood();
    $secondGood = mobileGood();
    $firstDevice = Device::factory()->create(['model_id' => $firstGood->id]);
    $secondDevice = Device::factory()->create(['model_id' => $secondGood->id]);

    expect(fn () => app(ReceiptService::class)->save([
        'warehouse_id' => $warehouse->id,
        'rows' => [
            ['item_id' => $firstGood->id, 'amount' => 1, 'package_barcode' => 'C-SHARED-BOX', 'barcodes' => [$firstDevice->barcode]],
            ['item_id' => $secondGood->id, 'amount' => 1, 'package_barcode' => 'C-SHARED-BOX', 'barcodes' => [$secondDevice->barcode]],
        ],
    ]))->toThrow(ValidationException::class);

    expect(Receipt::query()->count())->toBe(0)
        ->and(DB::table('receipt_devices')->count())->toBe(0)
        ->and(WarehouseBalance::query()->count())->toBe(0)
        ->and(DevicePackage::query()->count())->toBe(0)
        ->and(DeviceStatusOperation::query()->count())->toBe(0)
        ->and($firstDevice->fresh()->status)->toBe(DeviceStatusEnum::Pending)
        ->and($secondDevice->fresh()->status)->toBe(DeviceStatusEnum::Pending);
});
