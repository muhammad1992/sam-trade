<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Export\DeviceExport;
use Modules\Trade\Filament\Resources\DeviceResource\Pages\ListDevices;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ViewAny:Device', 'web'));
    $this->actingAs($user);
    $this->freezeTime();
    Excel::fake();
});

it('exports only devices matching the active table filter', function (string $filter, string|bool $value, array $expectedIndexes) {
    $good = GoodFactory::new()->create();
    $otherGood = GoodFactory::new()->create();
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'BOX-A', 'container_number' => 'CONTAINER-A']);
    $otherPackage = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'BOX-B', 'container_number' => 'CONTAINER-B']);
    $devices = collect([
        Device::factory()->create(['model_id' => $good->id, 'device_package_id' => $package->id, 'status' => DeviceStatusEnum::InStock]),
        Device::factory()->create(['model_id' => $good->id, 'device_package_id' => $otherPackage->id, 'status' => DeviceStatusEnum::Sold]),
        Device::factory()->create(['model_id' => $otherGood->id, 'status' => DeviceStatusEnum::Pending]),
    ]);
    $value = match ($value) {
        'model' => $good->id,
        'package' => $package->id,
        default => $value,
    };

    Livewire::test(ListDevices::class)
        ->filterTable($filter, $value)
        ->callAction('export');

    Excel::assertDownloaded('devices_'.now()->format('Y-m-d_H-i').'.xlsx', function (DeviceExport $export) use ($devices, $expectedIndexes): bool {
        expect($export->query()->pluck('id')->all())->toEqualCanonicalizing(
            $devices->only($expectedIndexes)->pluck('id')->all(),
        );

        return true;
    });
})->with([
    'model' => ['model_id', 'model', [0, 1]],
    'status' => ['status', '1', [0]],
    'zero status' => ['status', '0', [2]],
    'container' => ['container_number', 'CONTAINER-A', [0]],
    'package' => ['device_package_id', 'package', [0]],
    'with package' => ['has_package', true, [0, 1]],
    'without package' => ['has_package', false, [2]],
]);

it('exports every matching page with combined filters search and sorting', function () {
    $good = GoodFactory::new()->create(['name' => 'Selected model']);
    $matching = Device::factory()->count(12)->sequence(
        fn ($sequence): array => ['barcode' => 'MATCH-'.str_pad((string) $sequence->index, 2, '0', STR_PAD_LEFT)],
    )->create(['model_id' => $good->id, 'status' => DeviceStatusEnum::InStock]);
    Device::factory()->create(['model_id' => $good->id, 'status' => DeviceStatusEnum::Sold, 'barcode' => 'MATCH-SOLD']);
    Device::factory()->create(['status' => DeviceStatusEnum::InStock, 'barcode' => 'MATCH-OTHER-MODEL']);
    Device::factory()->create(['model_id' => $good->id, 'status' => DeviceStatusEnum::InStock, 'barcode' => 'UNRELATED']);

    Livewire::test(ListDevices::class)
        ->set('tableRecordsPerPage', 10)
        ->filterTable('model_id', $good->id)
        ->filterTable('status', DeviceStatusEnum::InStock->value)
        ->searchTable('MATCH-')
        ->sortTable('barcode', 'desc')
        ->callAction('export');

    Excel::assertDownloaded('devices_'.now()->format('Y-m-d_H-i').'.xlsx', function (DeviceExport $export) use ($matching): bool {
        expect($export->query()->pluck('id')->all())->toBe($matching->reverse()->values()->pluck('id')->all());

        return true;
    });
});

it('exports an empty result and all devices after clearing the search', function () {
    $device = Device::factory()->create();
    $component = Livewire::test(ListDevices::class)->searchTable('NO-MATCH')->callAction('export');

    Excel::assertDownloaded('devices_'.now()->format('Y-m-d_H-i').'.xlsx', function (DeviceExport $export): bool {
        expect($export->query()->count())->toBe(0);

        return true;
    });

    $component->searchTable('')->callAction('export');

    Excel::assertDownloaded('devices_'.now()->format('Y-m-d_H-i').'.xlsx', function (DeviceExport $export) use ($device): bool {
        expect($export->query()->pluck('id')->all())->toBe([$device->id]);

        return true;
    });
});
