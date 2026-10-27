<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Horizon\Contracts\JobRepository;
use Laravel\Horizon\Horizon;
use Livewire\Livewire;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Import\DevicePackageSpreadsheet;
use Modules\Trade\Jobs\ImportDevicePackagesJob;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
use OpenSpout\Common\Entity\Row;
use OpenSpout\Common\Exception\IOException;
use OpenSpout\Writer\CSV\Writer as CsvWriter;
use OpenSpout\Writer\XLSX\Options as XlsxWriterOptions;
use OpenSpout\Writer\XLSX\Writer as XlsxWriter;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    Storage::fake('public');

    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    $this->good = GoodFactory::new()->make();
    $this->good->id = 1;
    $this->good->save();

    $this->user = User::factory()->create();
    $this->user->givePermissionTo(Permission::findOrCreate('ViewAny:Device', 'web'));
    Filament::setCurrentPanel('trade');
});

/** @param list<array<int, mixed>> $rows */
function storeDeviceImport(string $path, array $rows): void
{
    Excel::store(new class($rows) implements FromArray
    {
        public function __construct(private readonly array $rows) {}

        public function array(): array
        {
            return $this->rows;
        }
    }, $path, 'public');
}

it('queues the uploaded file without importing devices during the web request', function (): void {
    Queue::fake();
    $this->actingAs($this->user);

    Livewire::test(ListDevices::class)
        ->callAction('import', data: [
            'file' => UploadedFile::fake()->createWithContent('devices.csv', ',,021260000001,C-QUEUE'),
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Импорт добавлен в очередь');

    Queue::assertPushed(ImportDevicePackagesJob::class, function (ImportDevicePackagesJob $job): bool {
        return $job->userId === $this->user->id
            && $job->connection === 'redis-imports'
            && $job->queue === 'imports'
            && Storage::disk('public')->exists($job->filePath);
    });
    $this->assertDatabaseCount('devices', 0);
    $this->assertDatabaseCount('device_packages', 0);
});

it('requires a file before queuing the import', function (): void {
    Queue::fake();
    $this->actingAs($this->user);

    Livewire::test(ListDevices::class)
        ->callAction('import', data: ['file' => null])
        ->assertHasActionErrors(['file' => 'required']);

    Queue::assertNothingPushed();
});

it('processes the import on Redis and records its completion in Horizon', function (): void {
    $path = 'imports/worker.xlsx';
    storeDeviceImport($path, [[null, null, '021260000001', 'C-WORKER']]);
    $prefix = 'samtrade_import_test_'.Str::uuid().':';
    $connection = config('database.redis.default');
    $connection['options']['prefix'] = $prefix.'queues:';
    config([
        'database.redis.import-tests' => $connection,
        'queue.connections.redis-imports.connection' => 'import-tests',
        'horizon.prefix' => $prefix.'horizon:',
    ]);
    Horizon::use(config('horizon.use'));
    Redis::purge('horizon');
    $queue = Queue::connection('redis-imports');
    $job = (new ImportDevicePackagesJob($path, $this->user->id))->beforeCommit();

    try {
        $id = $queue->push($job);
        $repository = app(JobRepository::class);
        expect($queue->size('imports'))->toBe(1)
            ->and($repository->getJobs([$id])->sole()->status)->toBe('pending');
        $this->assertDatabaseCount('devices', 0);

        $this->artisan('queue:work', [
            'connection' => 'redis-imports',
            '--queue' => 'imports',
            '--once' => true,
            '--no-interaction' => true,
        ])->assertSuccessful();

        expect(Device::query()->sole()->package->barcode)->toBe('C-WORKER')
            ->and($this->user->notifications()->sole()->data['title'])->toBe('Импорт устройств завершён')
            ->and($queue->size('imports'))->toBe(0)
            ->and($repository->getJobs([$id])->sole()->status)->toBe('completed');
        $this->assertDatabaseCount('failed_jobs', 0);
        Storage::disk('public')->assertMissing($path);
    } finally {
        $queue->clear('imports');
        $metadata = Redis::connection('horizon');

        foreach ($metadata->keys('*') as $key) {
            if (str_starts_with($key, $prefix.'horizon:')) {
                $metadata->del(substr($key, strlen($prefix.'horizon:')));
            }
        }

        Redis::purge('import-tests');
        Redis::purge('horizon');
    }
});

it('imports new devices from a serialized background job with an optional container', function (string $extension): void {
    $path = 'imports/devices.'.$extension;
    storeDeviceImport($path, [[null, null, '021260000001', 'C-NEW']]);
    $job = unserialize(serialize(new ImportDevicePackagesJob($path, $this->user->id)));

    app()->call([$job, 'handle']);

    $device = Device::query()->sole();
    $package = DevicePackage::query()->sole();
    expect($device->barcode)->toBe('021260000001')
        ->and($device->status)->toBe(DeviceStatusEnum::Pending)
        ->and($device->device_package_id)->toBe($package->id)
        ->and($package->container_number)->toBeNull()
        ->and($device->currentStatusOperation->actor_id)->toBe($this->user->id)
        ->and($this->user->notifications()->sole()->data['title'])->toBe('Импорт устройств завершён')
        ->and(Auth::check())->toBeFalse();
    Storage::disk('public')->assertMissing($path);
})->with(['csv', 'xlsx', 'xls']);

it('preserves existing statuses and active orders when attaching imported devices to a box', function (DeviceStatusEnum $status): void {
    $device = Device::factory()->create(['model_id' => $this->good->id, 'status' => $status]);
    $orderId = null;

    if (in_array($status, [DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold], true)) {
        $order = Order::withoutEvents(fn (): Order => Order::create([
            'date' => now()->toDateString(),
            'warehouse_id' => Warehouse::factory()->create()->id,
            'status' => $status === DeviceStatusEnum::Sold ? OrderStatusesEnum::COMPLETED : OrderStatusesEnum::PROCESSING,
        ]));
        $orderId = $order->id;
        $device->forceFill(['active_order_id' => $orderId])->saveQuietly();
    }

    $path = 'imports/status.csv';
    storeDeviceImport($path, [['CONTAINER-1', null, $device->barcode, 'C-STATUS']]);
    app()->call([new ImportDevicePackagesJob($path, $this->user->id), 'handle']);

    $device->refresh();
    expect($device->status)->toBe($status)
        ->and($device->active_order_id)->toBe($orderId)
        ->and($device->package->container_number)->toBe('CONTAINER-1')
        ->and($device->currentStatusOperation->operation_type)->toBe('placement')
        ->and($device->currentStatusOperation->actor_id)->toBe($this->user->id)
        ->and(Auth::check())->toBeFalse();
})->with(DeviceStatusEnum::cases());

it('does not duplicate devices or history or clear the container on repeated imports', function (): void {
    $path = 'imports/repeat.csv';
    storeDeviceImport($path, [['CONTAINER-1', null, '021260000001', 'C-REPEAT']]);
    app()->call([new ImportDevicePackagesJob($path, $this->user->id), 'handle']);
    $operationId = Device::query()->sole()->current_status_operation_id;

    storeDeviceImport($path, [[null, null, '021260000001', 'C-REPEAT']]);
    app()->call([new ImportDevicePackagesJob($path, $this->user->id), 'handle']);

    expect(Device::query()->count())->toBe(1)
        ->and(DevicePackage::query()->sole()->container_number)->toBe('CONTAINER-1')
        ->and(DeviceStatusOperation::query()->count())->toBe(2)
        ->and(Device::query()->sole()->current_status_operation_id)->toBe($operationId);
});

it('retains the file for retries and reports a failed import without changing the existing box', function (): void {
    $package = DevicePackage::create(['barcode' => 'C-ORIGINAL', 'model_id' => $this->good->id]);
    $device = Device::factory()->create([
        'model_id' => $this->good->id,
        'device_package_id' => $package->id,
        'status' => DeviceStatusEnum::Sold,
    ]);
    $path = 'imports/conflict.csv';
    storeDeviceImport($path, [[null, null, $device->barcode, 'C-OTHER']]);
    $job = new ImportDevicePackagesJob($path, $this->user->id);

    try {
        app()->call([$job, 'handle']);
        test()->fail('An import must reject a device already assigned to another box.');
    } catch (ValidationException $exception) {
        expect($this->user->notifications()->count())->toBe(0);
        $job->failed($exception);
    }

    expect($device->fresh()->status)->toBe(DeviceStatusEnum::Sold)
        ->and($device->fresh()->device_package_id)->toBe($package->id)
        ->and(DevicePackage::query()->count())->toBe(1)
        ->and(DeviceStatusOperation::query()->count())->toBe(0)
        ->and($this->user->notifications()->sole()->data['title'])->toBe('Ошибка импорта устройств')
        ->and(Auth::check())->toBeFalse();
    Storage::disk('public')->assertExists($path);
});

it('processes files spanning several chunks and retries completed chunks without duplicate history', function (string $extension): void {
    $path = 'imports/chunks.'.$extension;
    $rows = array_fill(0, 500, [null, null, '021260000001', 'C-CHUNKS']);
    $rows[] = [null, null, '021260000001', 'C-CONFLICT'];
    storeDeviceImport($path, $rows);
    $job = new ImportDevicePackagesJob($path, $this->user->id);

    foreach ([1, 2] as $attempt) {
        expect(fn () => app()->call([$job, 'handle']))->toThrow(ValidationException::class);
        expect(Device::query()->sole()->package->barcode)->toBe('C-CHUNKS')
            ->and(DeviceStatusOperation::query()->count())->toBe(2)
            ->and($this->user->notifications()->count())->toBe(0);
    }

    Storage::disk('public')->assertExists($path);
})->with(['csv', 'xlsx']);

it('streams xlsx and csv imports without using the PhpSpreadsheet importer', function (string $extension): void {
    $path = 'imports/stream.'.$extension;
    storeDeviceImport($path, [[null, null, '021260000001', 'C-STREAM']]);
    Excel::shouldReceive('import')->never();

    app()->call([new ImportDevicePackagesJob($path, $this->user->id), 'handle']);

    expect(Device::query()->sole()->barcode)->toBe('021260000001');
})->with(['csv', 'xlsx']);

it('preserves leading zeroes and optional headers in BOM encoded csv and plain text uploads', function (string $delimiter, string $extension): void {
    $path = 'imports/delimiter.'.$extension;
    $headers = ['Контейнер', 'Серийный номер', 'Штрих-код устройства', 'Штрих-код коробки'];
    $values = ['"CONTAINER,2;3"', '', '021260000001', 'C-CSV'];
    Storage::disk('public')->put($path, "\xEF\xBB\xBF".implode($delimiter, $headers)."\n\n".implode($delimiter, $values)."\n");

    app()->call([new ImportDevicePackagesJob($path, $this->user->id), 'handle']);

    expect(Device::query()->sole()->barcode)->toBe('021260000001')
        ->and(DevicePackage::query()->sole()->container_number)->toBe('CONTAINER,2;3');
})->with([
    'comma' => [',', 'csv'],
    'semicolon' => [';', 'csv'],
    'tab' => ["\t", 'csv'],
    'pipe' => ['|', 'csv'],
    'plain text csv' => [',', 'txt'],
]);

it('imports all worksheets and flushes a final partial batch', function (): void {
    $path = 'imports/sheets.xlsx';
    Storage::disk('public')->makeDirectory('imports');
    $writer = new XlsxWriter;
    $writer->openToFile(Storage::disk('public')->path($path));
    $writer->addRow(Row::fromValues(['Контейнер', 'Серийный номер', 'Штрих-код устройства', 'Штрих-код коробки']));
    $writer->addRow(Row::fromValues([null, null, '021260000001', 'C-SHEET-1']));
    $writer->addNewSheetAndMakeItCurrent();
    $writer->addRow(Row::fromValues([null, null, '021260000002', 'C-SHEET-2']));
    $writer->close();

    app()->call([new ImportDevicePackagesJob($path, $this->user->id), 'handle']);

    expect(Device::query()->orderBy('barcode')->pluck('barcode')->all())->toBe(['021260000001', '021260000002'])
        ->and(DevicePackage::query()->count())->toBe(2);
});

it('keeps memory bounded when streaming a large spreadsheet', function (string $extension, bool $inlineStrings): void {
    $path = 'imports/large.'.$extension;
    Storage::disk('public')->makeDirectory('imports');
    $options = new XlsxWriterOptions;
    $options->SHOULD_USE_INLINE_STRINGS = $inlineStrings;
    $writer = $extension === 'xlsx' ? new XlsxWriter($options) : new CsvWriter;
    $writer->openToFile(Storage::disk('public')->path($path));

    for ($index = 1; $index <= 20000; $index++) {
        $writer->addRow(Row::fromValues(['CONTAINER-'.$index, null, sprintf('021260%06d', $index), 'C-'.$index]));
    }

    $writer->close();
    $initialMemory = memory_get_usage();
    $maximumGrowth = 0;
    $count = 0;
    $lastRow = [];

    foreach ((new DevicePackageSpreadsheet)->rows(Storage::disk('public')->path($path)) as $row) {
        $count++;
        $lastRow = $row;
        $maximumGrowth = max($maximumGrowth, memory_get_usage() - $initialMemory);
    }

    expect($count)->toBe(20000)
        ->and($lastRow[2])->toBe('021260020000')
        ->and($maximumGrowth)->toBeLessThan(8 * 1024 * 1024);
})->with([
    'csv' => ['csv', true],
    'xlsx inline strings' => ['xlsx', true],
    'xlsx shared strings' => ['xlsx', false],
]);

it('retains a corrupt xlsx for retries and reports the reader error without importing rows', function (): void {
    $path = 'imports/corrupt.xlsx';
    Storage::disk('public')->put($path, 'This is not an Excel workbook.');
    $job = new ImportDevicePackagesJob($path, $this->user->id);

    try {
        app()->call([$job, 'handle']);
        test()->fail('A corrupt workbook must fail the import.');
    } catch (IOException $exception) {
        expect($this->user->notifications()->count())->toBe(0);
        $job->failed($exception);
    }

    expect($this->user->notifications()->sole()->data['title'])->toBe('Ошибка импорта устройств')
        ->and(Auth::check())->toBeFalse();
    $this->assertDatabaseCount('devices', 0);
    Storage::disk('public')->assertExists($path);
});

it('reports missing source files through the failure notification', function (): void {
    $job = new ImportDevicePackagesJob('imports/missing.csv', $this->user->id);

    try {
        app()->call([$job, 'handle']);
        test()->fail('A missing import file must fail the job.');
    } catch (RuntimeException $exception) {
        $job->failed($exception);
    }

    expect($this->user->notifications()->sole()->data['body'])->toContain('Файл импорта не найден');
    $this->assertDatabaseCount('devices', 0);
});

it('keeps the import retry window longer than its timeout and enables completion notifications', function (): void {
    $job = new ImportDevicePackagesJob('imports/devices.csv', $this->user->id);

    expect(config('queue.connections.'.$job->connection.'.retry_after'))->toBeGreaterThan($job->timeout)
        ->and(Filament::getCurrentPanel()->hasDatabaseNotifications())->toBeTrue();
});

it('accepts uploads above the previous 12 MB limit and rejects files above 200 MB', function (): void {
    $rules = ['file' => config('livewire.temporary_file_upload.rules')];

    expect(Validator::make(['file' => UploadedFile::fake()->create('devices.csv', 13000)], $rules)->passes())->toBeTrue()
        ->and(Validator::make(['file' => UploadedFile::fake()->create('devices.csv', 204801)], $rules)->fails())->toBeTrue();
});
