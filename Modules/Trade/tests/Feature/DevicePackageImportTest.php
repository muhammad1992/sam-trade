<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Jobs\ImportDevicePackagesJob;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\DeviceStatusOperation;
use Modules\Trade\Models\Order;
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
            && $job->connection === 'database-imports'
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

it('processes the import and its notification using the database import queue worker', function (): void {
    $path = 'imports/worker.csv';
    storeDeviceImport($path, [[null, null, '021260000001', 'C-WORKER']]);
    $job = (new ImportDevicePackagesJob($path, $this->user->id))->beforeCommit();
    Queue::connection('database-imports')->push($job);

    $this->assertDatabaseCount('devices', 0);
    $this->assertDatabaseCount('jobs', 1);

    $this->artisan('queue:work', [
        'connection' => 'database-imports',
        '--queue' => 'imports',
        '--once' => true,
        '--no-interaction' => true,
    ])->assertSuccessful();

    expect(Device::query()->sole()->package->barcode)->toBe('C-WORKER')
        ->and($this->user->notifications()->sole()->data['title'])->toBe('Импорт устройств завершён');
    $this->assertDatabaseCount('jobs', 0);
    $this->assertDatabaseCount('failed_jobs', 0);
    Storage::disk('public')->assertMissing($path);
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
})->with(['csv', 'xlsx']);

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

it('processes files spanning several chunks and retries completed chunks without duplicate history', function (): void {
    $path = 'imports/chunks.csv';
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
