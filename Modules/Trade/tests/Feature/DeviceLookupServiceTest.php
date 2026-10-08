<?php

use Illuminate\Database\Eloquent\Factories\Sequence;
use Illuminate\Database\Events\QueryExecuted;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Services\DeviceLookupService;

require_once __DIR__.'/../../../Mobile/tests/Feature/Helpers.php';

beforeEach(function (): void {
    mobileCurrency();
    $this->lookup = app(DeviceLookupService::class);
});

it('finds exact device barcodes and legacy factory numbers after trimming and uppercasing', function (string $term): void {
    $device = Device::factory()->create(['barcode' => 'D-ABC123', 'factory_number' => 'LEGACY123']);
    $result = $this->lookup->search($term);
    expect($result['type'])->toBe('device')->and($result['device']->is($device))->toBeTrue();
})->with(['D-ABC123', 'LEGACY123', ' d-abc123 ']);

it('finds a lowercase scanned package and loads only its current devices', function (): void {
    $good = GoodFactory::new()->create();
    $package = DevicePackage::create(['barcode' => 'C13ABC', 'model_id' => $good->id]);
    $device = Device::factory()->create(['device_package_id' => $package->id]);
    Device::factory()->create();
    $result = $this->lookup->search(' c13abc ');
    expect($result['type'])->toBe('package')
        ->and($result['package']->devices->pluck('id')->all())->toBe([$device->id]);
});

it('returns candidates for repeated factory numbers and cross-table exact matches', function (bool $crossTable): void {
    $device = Device::factory()->create(['factory_number' => 'SAME123']);
    if ($crossTable) {
        DevicePackage::create(['barcode' => 'SAME123', 'model_id' => $device->model_id]);
    } else {
        Device::factory()->create(['factory_number' => 'SAME123']);
    }
    $result = $this->lookup->search('SAME123');
    expect($result['type'])->toBe('candidates')
        ->and($result['devices']->count() + $result['packages']->count())->toBe(2);
})->with([true, false]);

it('allows partial matches only from five characters and opens a single match directly', function (): void {
    $first = Device::factory()->create(['barcode' => 'PREFIX12345A']);
    expect($this->lookup->search('1234')['type'])->toBe('not_found')
        ->and($this->lookup->search('12345')['device']->is($first))->toBeTrue();
    $second = Device::factory()->create(['barcode' => 'PREFIX12345B']);
    $result = $this->lookup->search('12345');
    expect($result['type'])->toBe('candidates')
        ->and($result['devices']->pluck('id')->all())->toBe([$first->id, $second->id]);
});

it('treats wildcard and escape characters literally during partial searches', function (string $literal, string $other): void {
    $device = Device::factory()->create(['barcode' => 'PREFIX'.$literal.'END']);
    Device::factory()->create(['barcode' => 'PREFIX'.$other.'END']);
    $result = $this->lookup->search($literal);
    expect($result['type'])->toBe('device')->and($result['device']->is($device))->toBeTrue();
})->with([
    'percent' => ['12%45', '12X45'],
    'underscore' => ['12_45', '12X45'],
    'backslash' => ['12\\45', '1245'],
]);

it('limits each kind of candidate and asks for a more specific query', function (): void {
    $good = GoodFactory::new()->create();
    Device::factory()->count(21)->sequence(fn (Sequence $sequence): array => ['barcode' => 'MATCH-'.$sequence->index])->create(['model_id' => $good->id]);
    foreach (range(1, 21) as $index) {
        DevicePackage::create(['barcode' => 'C-MATCH-'.$index, 'model_id' => $good->id]);
    }
    $result = $this->lookup->search('MATCH');
    expect($result['type'])->toBe('candidates')
        ->and($result['devices'])->toHaveCount(20)
        ->and($result['packages'])->toHaveCount(20)
        ->and($result['limit_reached'])->toBeTrue();
});

it('detects the good of an unregistered factory barcode and rejects unknown or empty input', function (): void {
    $good = GoodFactory::new()->make();
    $good->id = 11;
    $good->save();
    $result = $this->lookup->search('023260123456');
    expect($result['type'])->toBe('not_found')
        ->and($result['detected_good']->is($good))->toBeTrue()
        ->and($this->lookup->search('unknown')['detected_good'])->toBeNull()
        ->and($this->lookup->search('   ')['detected_good'])->toBeNull();
});

it('loads package rows without queries when their displayed relations are read', function (): void {
    $good = GoodFactory::new()->create();
    $package = DevicePackage::create(['barcode' => 'C-NO-N-PLUS-ONE', 'model_id' => $good->id]);
    Device::factory()->count(5)->create(['device_package_id' => $package->id, 'model_id' => $good->id]);
    $result = $this->lookup->search($package->barcode);
    $queries = [];
    $recording = true;
    Device::getConnectionResolver()->connection()->listen(function (QueryExecuted $query) use (&$queries, &$recording): void {
        if ($recording) {
            $queries[] = $query->sql;
        }
    });
    try {
        foreach ($result['package']->devices as $device) {
            $device->model?->name;
            $device->activeOrder?->customer?->name;
            $device->receipts->first()?->date;
        }
    } finally {
        $recording = false;
    }
    expect($queries)->toBe([]);
});

it('omits cancelled receipt membership from package rows while retaining legacy receipts', function (): void {
    $good = GoodFactory::new()->create();
    $warehouse = Warehouse::factory()->create();
    $package = DevicePackage::create(['barcode' => 'C-RECEIPTS', 'model_id' => $good->id]);
    $device = Device::factory()->create(['device_package_id' => $package->id, 'model_id' => $good->id]);
    $legacy = Receipt::withoutEvents(fn (): Receipt => Receipt::factory()->create([
        'date' => '2026-09-01', 'warehouse_id' => $warehouse->id, 'item_id' => $good->id,
    ]));
    $cancelled = Receipt::withoutEvents(fn (): Receipt => Receipt::factory()->create([
        'date' => '2026-09-02', 'warehouse_id' => $warehouse->id, 'item_id' => $good->id,
    ]));
    $legacy->devices()->attach($device);
    $cancelled->devices()->attach($device);
    DeviceStatusOperation::factory()->create([
        'device_id' => $device->id, 'operation_type' => 'receipt', 'source_type' => $cancelled->getMorphClass(),
        'source_id' => $cancelled->id, 'cancelled_at' => now(),
    ]);
    $row = $this->lookup->search($package->barcode)['package']->devices->first();
    expect($row->receipts->pluck('id')->all())->toBe([$legacy->id]);
});
