<?php

use App\Enums\RolesEnum;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Filament\Resources\StockConfirmationResource\Pages\ListStockConfirmations;
use Modules\Trade\Filament\Resources\StockConfirmationResource\Pages\ViewStockConfirmation;
use Modules\Trade\Filament\Resources\StockConfirmationResource\StockConfirmationResource;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\StockConfirmation;
use Modules\Trade\Models\StockConfirmationDevice;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Cell\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
    Filament::setCurrentPanel('trade');
    $this->director = stockConfirmationResourceUser(RolesEnum::DIRECTOR);
    $this->actingAs($this->director);
});

function stockConfirmationResourceUser(RolesEnum $role): User
{
    $user = User::factory()->create();
    $user->assignRole(Role::findOrCreate($role->value, 'web'));

    return $user;
}

/** @return array{confirmation: StockConfirmation, device: Device, package: DevicePackage, good: Good} */
function stockConfirmationResourceDocument(): array
{
    $good = GoodFactory::new()->create(['name' => 'Исходная модель']);
    $package = DevicePackage::create(['barcode' => 'C13A0161000601', 'model_id' => $good->id]);
    $device = Device::factory()->create(['model_id' => $good->id, 'device_package_id' => $package->id]);
    $confirmation = StockConfirmation::factory()->create([
        'device_package_id' => $package->id,
        'confirmed_at' => '2026-09-06 12:30:00',
        'note' => 'Проверка склада',
    ]);
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $confirmation->id,
        'device_id' => $device->id,
        'snapshot' => [
            'barcode' => '021250900001',
            'factory_number' => '021250900001',
            'model_id' => $good->id,
            'device_package_id' => $package->id,
            'status' => DeviceStatusEnum::InStock->value,
        ],
    ]);

    return compact('confirmation', 'device', 'package', 'good');
}

it('lets directors list all confirmations newest first without mutation actions', function () {
    ['confirmation' => $confirmation] = stockConfirmationResourceDocument();
    $cancelled = StockConfirmation::factory()->create(['confirmed_at' => '2026-09-07', 'cancelled_at' => '2026-09-08']);

    expect(StockConfirmationResource::canViewAny())->toBeTrue()
        ->and(StockConfirmationResource::canCreate())->toBeFalse()
        ->and(StockConfirmationResource::canEdit($confirmation))->toBeFalse()
        ->and(StockConfirmationResource::canDelete($confirmation))->toBeFalse()
        ->and(StockConfirmationResource::getPages())->toHaveKeys(['index', 'view'])
        ->and(StockConfirmationResource::getPages())->not->toHaveKeys(['create', 'edit']);

    $this->get(StockConfirmationResource::getUrl('index'))->assertSuccessful();
    $this->get(StockConfirmationResource::getUrl('view', ['record' => $confirmation]))->assertSuccessful();

    Livewire::test(ListStockConfirmations::class)
        ->assertCanSeeTableRecords([$cancelled, $confirmation], inOrder: true)
        ->assertTableColumnStateSet('devices_count', 1, record: $confirmation)
        ->assertTableColumnStateSet('devices_count', 0, record: $cancelled)
        ->assertTableColumnStateSet('status', 'Отменена', record: $cancelled)
        ->assertActionDoesNotExist('create')
        ->assertActionDoesNotExist(TestAction::make('edit')->table($confirmation))
        ->assertActionDoesNotExist(TestAction::make('delete')->table($confirmation))
        ->assertActionDoesNotExist(TestAction::make('cancel')->table($confirmation));
});

it('denies non-directors even with view permissions and ownership', function (RolesEnum $role) {
    $user = stockConfirmationResourceUser($role);
    $user->givePermissionTo([
        Permission::findOrCreate('ViewAny:StockConfirmation', 'web'),
        Permission::findOrCreate('View:StockConfirmation', 'web'),
    ]);
    $confirmation = StockConfirmation::factory()->create(['created_by' => $user->id]);
    $this->actingAs($user);

    expect(StockConfirmationResource::canAccess())->toBeFalse()
        ->and(StockConfirmationResource::canView($confirmation))->toBeFalse()
        ->and(collect(Filament::getNavigation())->flatMap(fn ($group) => $group->getItems())->map(fn ($item) => $item->getLabel())->all())->not->toContain('Инвентаризация');

    $this->get(StockConfirmationResource::getUrl('index'))->assertForbidden();
    $this->get(StockConfirmationResource::getUrl('view', ['record' => $confirmation]))->assertForbidden();
    Livewire::test(ListStockConfirmations::class)->assertForbidden();
    Livewire::test(ViewStockConfirmation::class, ['record' => $confirmation->getRouteKey()])->assertForbidden();
})->with([RolesEnum::ADMIN, RolesEnum::STOREKEEPER, RolesEnum::SELLER, RolesEnum::OPERATOR]);

it('does not allow guests to access inventory', function () {
    Filament::auth()->logout();

    expect(StockConfirmationResource::canAccess())->toBeFalse();
    $this->get(StockConfirmationResource::getUrl('index'))->assertRedirect(Filament::getLoginUrl());
});

it('searches historical device barcodes and package barcodes', function (string $search) {
    ['confirmation' => $confirmation] = stockConfirmationResourceDocument();
    $other = StockConfirmation::factory()->create();

    Livewire::test(ListStockConfirmations::class)
        ->searchTable($search)
        ->assertCanSeeTableRecords([$confirmation])
        ->assertCanNotSeeTableRecords([$other]);
})->with(['021250900', 'C13A0161']);

it('finds a rejected barcode in a document with no accepted devices', function () {
    $confirmation = StockConfirmation::factory()->create([
        'result' => ['errors' => [['barcode' => 'UNKNOWN001', 'reason' => 'unknown_model']]],
    ]);
    $other = StockConfirmation::factory()->create();

    Livewire::test(ListStockConfirmations::class)
        ->searchTable('UNKNOWN001')
        ->assertCanSeeTableRecords([$confirmation])
        ->assertCanNotSeeTableRecords([$other]);

    Livewire::test(ViewStockConfirmation::class, ['record' => $confirmation->getRouteKey()])
        ->assertOk()->assertSee('UNKNOWN001')->assertSee('Неизвестная модель');
});

it('combines employee date status filters and barcode search', function () {
    ['confirmation' => $confirmation] = stockConfirmationResourceDocument();
    $cancelled = StockConfirmation::factory()->create([
        'created_by' => $confirmation->created_by,
        'device_package_id' => $confirmation->device_package_id,
        'confirmed_at' => '2026-09-06 23:59:59',
        'cancelled_at' => '2026-09-07',
    ]);
    $outsideDate = StockConfirmation::factory()->create([
        'created_by' => $confirmation->created_by,
        'device_package_id' => $confirmation->device_package_id,
        'confirmed_at' => '2026-09-07 00:00:00',
    ]);
    $otherEmployee = StockConfirmation::factory()->create([
        'device_package_id' => $confirmation->device_package_id,
        'confirmed_at' => '2026-09-06',
    ]);

    Livewire::test(ListStockConfirmations::class)
        ->searchTable('C13A0161')
        ->filterTable('created_by', $confirmation->created_by)
        ->filterTable('confirmed_at', ['from' => '2026-09-06', 'until' => '2026-09-06'])
        ->assertCanSeeTableRecords([$confirmation, $cancelled])
        ->assertCanNotSeeTableRecords([$outsideDate, $otherEmployee])
        ->filterTable('cancelled_at', false)
        ->assertCanSeeTableRecords([$confirmation])
        ->assertCanNotSeeTableRecords([$cancelled])
        ->filterTable('cancelled_at', true)
        ->assertCanSeeTableRecords([$cancelled])
        ->assertCanNotSeeTableRecords([$confirmation]);
});

it('shows historical snapshots cancellation and rejection reasons after a device changes', function () {
    ['confirmation' => $confirmation, 'device' => $device] = stockConfirmationResourceDocument();
    $device->update([
        'model_id' => GoodFactory::new()->create(['name' => 'Новая модель'])->id,
        'device_package_id' => null,
        'status' => DeviceStatusEnum::Sold,
    ]);
    $confirmation->update([
        'cancelled_at' => '2026-09-08 14:15:00',
        'cancelled_by' => $this->director->id,
        'cancellation_reason' => 'Ошибочный скан',
        'result' => ['errors' => [
            ['barcode' => 'REJECT001', 'reason' => 'unknown_model'],
            ['barcode' => 'REJECT002', 'reason' => 'identity_conflict'],
            ['barcode' => 'REJECT003', 'reason' => 'package_model_mismatch'],
            ['barcode' => 'REJECT004', 'reason' => 'already_packaged'],
            ['barcode' => 'REJECT005', 'reason' => 'future_reason'],
        ]],
    ]);

    Livewire::test(ViewStockConfirmation::class, ['record' => $confirmation->getRouteKey()])
        ->assertOk()
        ->assertSee('06.09.2026 12:30')
        ->assertSee('Проверка склада')
        ->assertSee('021250900001')
        ->assertSee('Исходная модель')
        ->assertDontSee('Новая модель')
        ->assertSee('C13A0161000601')
        ->assertSee('На складе')
        ->assertSee('Отменена')
        ->assertSee('08.09.2026 14:15')
        ->assertSee($this->director->name)
        ->assertSee('Ошибочный скан')
        ->assertSee('Неизвестная модель')
        ->assertSee('Заводской номер не совпадает со штрих-кодом')
        ->assertSee('Модель не соответствует коробке')
        ->assertSee('Счётчик уже в другой коробке')
        ->assertSee('future_reason')
        ->assertActionDoesNotExist('edit')
        ->assertActionDoesNotExist('delete')
        ->assertActionDoesNotExist('cancel');
});

it('downloads the selected inventory snapshots as a real Excel file', function (bool $cancelled) {
    ['confirmation' => $confirmation, 'device' => $device, 'good' => $good] = stockConfirmationResourceDocument();
    $good->update(['name' => '=1+1']);
    $device->update([
        'model_id' => GoodFactory::new()->create(['name' => 'Новая модель'])->id,
        'device_package_id' => null,
        'status' => DeviceStatusEnum::Sold,
    ]);
    StockConfirmationDevice::factory()->create();
    if ($cancelled) {
        $confirmation->update(['cancelled_at' => now()]);
    }

    $component = Livewire::test(ViewStockConfirmation::class, ['record' => $confirmation->getRouteKey()])
        ->callAction('exportExcel')
        ->assertFileDownloaded('inventory_'.$confirmation->id.'.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'inventory-export-');
    try {
        file_put_contents($path, base64_decode($component->effects['download']['content'], true));
        Cell::setValueBinder(new DefaultValueBinder);
        $workbook = IOFactory::load($path);
        $sheet = $workbook->getActiveSheet();

        expect($sheet->toArray(formatData: false))->toBe([
            ['№', 'Штрих-код', 'Заводской номер', 'Модель', 'Коробка', 'Статус'],
            [1, '021250900001', '021250900001', '=1+1', 'C13A0161000601', 'На складе'],
        ])
            ->and($sheet->getCell('B2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('C2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getCell('D2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getFreezePane())->toBe('A2')
            ->and($sheet->getAutoFilter()->getRange())->toBe('A1:F2')
            ->and($sheet->getStyle('A1')->getFont()->getBold())->toBeTrue();
        $workbook->disconnectWorksheets();
    } finally {
        unlink($path);
    }
})->with(['confirmed' => false, 'cancelled' => true]);

it('exports an empty inventory with column headings', function () {
    $confirmation = StockConfirmation::factory()->create();
    $component = Livewire::test(ViewStockConfirmation::class, ['record' => $confirmation->getRouteKey()])
        ->callAction('exportExcel')
        ->assertFileDownloaded('inventory_'.$confirmation->id.'.xlsx');

    $path = tempnam(sys_get_temp_dir(), 'inventory-export-');
    try {
        file_put_contents($path, base64_decode($component->effects['download']['content'], true));
        Cell::setValueBinder(new DefaultValueBinder);
        $workbook = IOFactory::load($path);
        expect($workbook->getActiveSheet()->toArray())->toBe([
            ['№', 'Штрих-код', 'Заводской номер', 'Модель', 'Коробка', 'Статус'],
        ]);
        $workbook->disconnectWorksheets();
    } finally {
        unlink($path);
    }
});

it('blocks exports when director access is revoked after opening the document', function (RolesEnum $role) {
    $confirmation = StockConfirmation::factory()->create();
    $component = Livewire::test(ViewStockConfirmation::class, ['record' => $confirmation->getRouteKey()]);
    $this->director->syncRoles(Role::findOrCreate($role->value, 'web'));
    $this->actingAs($this->director->fresh());

    $component->call('mountAction', 'exportExcel')->assertForbidden()->assertNoFileDownloaded();
})->with([RolesEnum::STOREKEEPER, RolesEnum::ADMIN]);

it('exports only checked inventories across pages with their document details', function () {
    ['confirmation' => $confirmation] = stockConfirmationResourceDocument();
    $cancelled = StockConfirmation::factory()->create([
        'confirmed_at' => '2026-09-08 14:15:00',
        'cancelled_at' => '2026-09-09',
    ]);
    $originalRow = $confirmation->devices()->firstOrFail();
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $cancelled->id,
        'device_id' => $originalRow->device_id,
        'snapshot' => $originalRow->snapshot,
    ]);
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $cancelled->id,
        'snapshot' => [...$originalRow->snapshot, 'barcode' => '021250900002', 'factory_number' => '021250900002'],
    ]);
    StockConfirmationDevice::factory()->create([
        'snapshot' => [...$originalRow->snapshot, 'barcode' => 'UNSELECTED'],
    ]);
    StockConfirmation::factory()->count(12)->create(['confirmed_at' => '2026-09-07']);

    $component = Livewire::test(ListStockConfirmations::class)
        ->set('tableRecordsPerPage', 10)
        ->assertCanSeeTableRecords([$cancelled])
        ->assertCanNotSeeTableRecords([$confirmation])
        ->selectTableRecords([$confirmation->id, $cancelled->id])
        ->callAction(TestAction::make('exportExcel')->table()->bulk())
        ->assertFileDownloaded('inventories.xlsx')
        ->assertDispatched('deselectAllTableRecords');

    $path = tempnam(sys_get_temp_dir(), 'inventories-export-');
    try {
        file_put_contents($path, base64_decode($component->effects['download']['content'], true));
        Cell::setValueBinder(new DefaultValueBinder);
        $workbook = IOFactory::load($path);
        $sheet = $workbook->getActiveSheet();
        $rows = $sheet->toArray(formatData: false);

        expect(array_shift($rows))->toBe([
            '№', 'Инвентаризация №', 'Дата инвентаризации', 'Сотрудник', 'Статус инвентаризации',
            'Штрих-код', 'Заводской номер', 'Модель', 'Коробка', 'Статус',
        ])
            ->and($rows)->toHaveCount(3)
            ->and(array_column($rows, 0))->toBe([1, 2, 3])
            ->and(array_column($rows, 5))->not->toContain('UNSELECTED')
            ->and(array_count_values(array_column($rows, 5))['021250900001'])->toBe(2)
            ->and($sheet->getCell('F2')->getDataType())->toBe(DataType::TYPE_STRING)
            ->and($sheet->getAutoFilter()->getRange())->toBe('A1:J4');

        $grouped = collect($rows)->groupBy(fn (array $row): int => $row[1]);
        expect($grouped[$confirmation->id]->all())->toHaveCount(1)
            ->and(array_slice($grouped[$confirmation->id][0], 1))->toBe([
                $confirmation->id, '06.09.2026 12:30', $confirmation->creator->name, 'Подтверждена',
                '021250900001', '021250900001', 'Исходная модель', 'C13A0161000601', 'На складе',
            ])
            ->and($grouped[$cancelled->id]->all())->toHaveCount(2)
            ->and(array_slice($grouped[$cancelled->id][0], 1, 4))->toBe([
                $cancelled->id, '08.09.2026 14:15', $cancelled->creator->name, 'Отменена',
            ]);
        $workbook->disconnectWorksheets();
    } finally {
        unlink($path);
    }
});

it('does not download a bulk export without selected inventories', function () {
    StockConfirmation::factory()->create();

    Livewire::test(ListStockConfirmations::class)
        ->call('mountAction', 'exportExcel', [], ['table' => true, 'bulk' => true])
        ->assertNoFileDownloaded();
});

it('blocks selected inventory exports after director access is revoked', function (RolesEnum $role) {
    $confirmation = StockConfirmation::factory()->create();
    $component = Livewire::test(ListStockConfirmations::class)->selectTableRecords([$confirmation->id]);
    $this->director->syncRoles(Role::findOrCreate($role->value, 'web'));
    $this->actingAs($this->director->fresh());

    $component->call('mountAction', 'exportExcel', [], ['table' => true, 'bulk' => true])
        ->assertNoFileDownloaded();

    expect(StockConfirmationResource::canViewAny())->toBeFalse();
})->with([RolesEnum::STOREKEEPER, RolesEnum::ADMIN]);

it('lists distinct inventory models from snapshots after devices change', function () {
    ['confirmation' => $confirmation, 'device' => $device] = stockConfirmationResourceDocument();
    $otherModel = GoodFactory::new()->create(['name' => 'Вторая модель']);
    $device->update(['model_id' => GoodFactory::new()->create(['name' => 'Текущая модель'])->id]);
    $snapshot = $confirmation->devices()->firstOrFail()->snapshot;
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $confirmation->id,
        'snapshot' => $snapshot,
    ]);
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $confirmation->id,
        'snapshot' => [...$snapshot, 'model_id' => $otherModel->id],
    ]);
    $empty = StockConfirmation::factory()->create();

    Livewire::test(ListStockConfirmations::class)
        ->assertTableColumnExists('models')
        ->assertTableColumnStateSet('models', ['Исходная модель', 'Вторая модель'], record: $confirmation)
        ->assertTableColumnStateSet('models', null, record: $empty)
        ->assertSee('Исходная модель')
        ->assertSee('Вторая модель')
        ->assertDontSee('Текущая модель');
});

it('shows a model id when a historical model is no longer available', function () {
    $confirmation = StockConfirmation::factory()->create();
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $confirmation->id,
        'snapshot' => ['model_id' => 987654321],
    ]);

    Livewire::test(ListStockConfirmations::class)
        ->assertTableColumnStateSet('models', ['987654321'], record: $confirmation);
});

it('filters inventories by multiple historical models together with barcode search', function () {
    ['confirmation' => $confirmation, 'device' => $device, 'good' => $good] = stockConfirmationResourceDocument();
    $currentModel = GoodFactory::new()->create(['name' => 'Текущая модель']);
    $device->update(['model_id' => $currentModel->id]);
    $other = StockConfirmation::factory()->create();
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $other->id,
        'snapshot' => ['model_id' => $currentModel->id, 'barcode' => '021250900001'],
    ]);

    $unrelated = StockConfirmation::factory()->create();
    StockConfirmationDevice::factory()->create([
        'stock_confirmation_id' => $unrelated->id,
        'snapshot' => ['model_id' => GoodFactory::new()->create()->id, 'barcode' => '021250900001'],
    ]);

    Livewire::test(ListStockConfirmations::class)
        ->searchTable('021250900001')
        ->filterTable('model_id', [$good->id])
        ->assertCanSeeTableRecords([$confirmation])
        ->assertCanNotSeeTableRecords([$other])
        ->filterTable('model_id', [$currentModel->id])
        ->assertCanSeeTableRecords([$other])
        ->assertCanNotSeeTableRecords([$confirmation])
        ->filterTable('model_id', [$good->id, $currentModel->id])
        ->assertCanSeeTableRecords([$confirmation, $other])
        ->assertCanNotSeeTableRecords([$unrelated])
        ->filterTable('model_id', [])
        ->assertCanSeeTableRecords([$confirmation, $other, $unrelated]);
});
