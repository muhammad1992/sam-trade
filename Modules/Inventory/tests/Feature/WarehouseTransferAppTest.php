<?php

use App\Models\User;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Actions\ReadWarehouseTransferImport;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages\ListWarehouseTransfers;
use Modules\Inventory\Livewire\WarehouseTransferApp;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Inventory\Models\WarehouseTransfer;
use Modules\Trade\Database\Factories\DeviceFactory;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\GoodCategory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Spatie\Permission\Models\Permission;

/**
 * @param  list<list<mixed>>  $rows
 */
function warehouseTransferSpreadsheet(array $rows): string
{
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->fromArray($rows, strictNullComparison: true);
    $path = tempnam(sys_get_temp_dir(), 'transfer').'.xlsx';
    (new Xlsx($spreadsheet))->save($path);

    return $path;
}

function warehouseTransferUser(array $permissions): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(array_map(fn (string $permission): Permission => Permission::findOrCreate($permission, 'web'), $permissions));

    return $user;
}

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
    Filament::setCurrentPanel('trade');
    $this->actingAs(warehouseTransferUser(['ViewAny:WarehouseTransfer', 'Create:WarehouseTransfer']));
    $this->from = Warehouse::factory()->create(['name' => 'Склад Офис Паст']);
    $this->to = Warehouse::factory()->create(['name' => 'Склад Офис Боло']);
    $this->category = GoodCategory::factory()->create(['name' => 'KAIFA']);
    $this->meter = GoodFactory::new()->create(['name' => '1-Фазный MA110P', 'category_id' => $this->category->id]);
    $this->threePhase = GoodFactory::new()->create(['name' => '80A 3-Фазный MA309P', 'category_id' => $this->category->id]);
    $this->payload = fn (array $overrides = []): array => array_values(array_merge([
        'date' => '2026-11-14',
        'fromWarehouseId' => $this->from->id,
        'toWarehouseId' => $this->to->id,
        'note' => null,
        'rows' => [['item_id' => $this->meter->id, 'amount' => 1]],
    ], $overrides));
});

it('opens the Mingle transfer dialog from the list page header', function () {
    Livewire::test(ListWarehouseTransfers::class)
        ->assertSeeLivewire(WarehouseTransferApp::class)
        ->assertActionVisible('create')
        ->assertActionExists('create', fn (Action $action): bool => $action->getAlpineClickHandler() === "\$dispatch('open-warehouse-transfer-dialog')");
});

it('hides the transfer dialog from users who cannot create transfers', function () {
    $this->actingAs(warehouseTransferUser(['ViewAny:WarehouseTransfer']));

    Livewire::test(ListWarehouseTransfers::class)
        ->assertDontSeeLivewire(WarehouseTransferApp::class)
        ->assertActionHidden('create');
});

it('supplies warehouses, categories and products to the dialog', function () {
    $data = app(WarehouseTransferApp::class)->mingleData();
    $goods = collect($data['goods'])->keyBy('id');

    expect($data['warehouses'])->toBe([
        ['id' => $this->from->id, 'name' => 'Склад Офис Паст'],
        ['id' => $this->to->id, 'name' => 'Склад Офис Боло'],
    ])
        ->and($data['categories'])->toBe([['id' => $this->category->id, 'name' => 'KAIFA']])
        ->and($goods[$this->meter->id])->toMatchArray(['name' => '1-Фазный MA110P', 'category_id' => $this->category->id, 'category_name' => 'KAIFA'])
        ->and($data['defaultDate'])->toBe(now()->format('Y-m-d'));
});

it('creates one transfer per product row and updates the warehouse balances', function () {
    Livewire::test(WarehouseTransferApp::class)
        ->call('save', ...($this->payload)([
            'note' => '  Для офиса  ',
            'rows' => [
                ['item_id' => $this->meter->id, 'amount' => 1],
                ['item_id' => $this->threePhase->id, 'amount' => '5'],
            ],
        ]))
        ->assertReturned(['success' => true, 'message' => 'Перемещение создано: 2 поз.']);

    $transfers = WarehouseTransfer::query()->orderBy('id')->get();
    $balance = fn (Warehouse $warehouse): float => (float) WarehouseBalance::query()
        ->where('warehouse_id', $warehouse->id)->where('item_id', $this->threePhase->id)->value('amount');

    expect($transfers)->toHaveCount(2)
        ->and($transfers->map->only(['from_warehouse_id', 'to_warehouse_id', 'item_id', 'amount', 'note'])->all())->toBe([
            ['from_warehouse_id' => $this->from->id, 'to_warehouse_id' => $this->to->id, 'item_id' => $this->meter->id, 'amount' => 1, 'note' => 'Для офиса'],
            ['from_warehouse_id' => $this->from->id, 'to_warehouse_id' => $this->to->id, 'item_id' => $this->threePhase->id, 'amount' => 5, 'note' => 'Для офиса'],
        ])
        ->and($transfers->every(fn (WarehouseTransfer $transfer): bool => $transfer->date->toDateString() === '2026-11-14'))->toBeTrue()
        ->and($balance($this->to))->toBe(5.0)
        ->and($balance($this->from))->toBe(-5.0);
});

it('recalculates the warehouse balances once for the whole document', function () {
    CalculateWarehouseBalanceFromDate::shouldRun()->once()->with('2026-11-14');

    Livewire::test(WarehouseTransferApp::class)
        ->call('save', ...($this->payload)([
            'rows' => [
                ['item_id' => $this->meter->id, 'amount' => 1],
                ['item_id' => $this->threePhase->id, 'amount' => 2],
                ['item_id' => $this->meter->id, 'amount' => 3],
            ],
        ]))
        ->assertReturned(fn (array $result): bool => $result['success']);

    expect(WarehouseTransfer::query()->count())->toBe(3);
});

it('rejects an invalid transfer document without saving anything', function (Closure $overrides, string $field, string $message) {
    Livewire::test(WarehouseTransferApp::class)
        ->call('save', ...($this->payload)($overrides->call($this)))
        ->assertReturned(fn (array $result): bool => $result['success'] === false
            && $result['message'] === $message
            && $result['errors'][$field] === [$message]);

    expect(WarehouseTransfer::query()->count())->toBe(0);
})->with([
    'same warehouse' => [fn (): array => ['toWarehouseId' => $this->from->id], 'toWarehouseId', 'Склад отправителя и склад получателя должны отличаться.'],
    'missing source warehouse' => [fn (): array => ['fromWarehouseId' => null], 'fromWarehouseId', 'Выберите склад, откуда перемещаются товары.'],
    'missing date' => [fn (): array => ['date' => null], 'date', 'Укажите дату перемещения.'],
    'no products' => [fn (): array => ['rows' => []], 'rows', 'Добавьте хотя бы один товар.'],
    'row without product' => [fn (): array => ['rows' => [['item_id' => null, 'amount' => 1]]], 'rows.0.item_id', 'Выберите товар во всех строках.'],
    'zero quantity' => [fn (): array => ['rows' => [['item_id' => $this->meter->id, 'amount' => 0]]], 'rows.0.amount', 'Количество должно быть больше нуля.'],
    'fractional quantity' => [fn (): array => ['rows' => [['item_id' => $this->meter->id, 'amount' => 1.5]]], 'rows.0.amount', 'Количество должно быть целым числом.'],
]);

it('forbids saving a transfer without the create permission', function () {
    $this->actingAs(warehouseTransferUser(['ViewAny:WarehouseTransfer']));

    Livewire::test(WarehouseTransferApp::class)
        ->call('save', ...($this->payload)())
        ->assertForbidden();

    expect(WarehouseTransfer::query()->count())->toBe(0);
});

it('resolves scanned device and package barcodes to products', function () {
    $device = DeviceFactory::new()->create(['model_id' => $this->meter->id]);
    $package = DevicePackage::query()->create(['barcode' => 'C-BOX-1', 'model_id' => $this->threePhase->id]);
    DeviceFactory::new()->count(3)->create(['model_id' => $this->threePhase->id, 'device_package_id' => $package->id]);
    DevicePackage::query()->create(['barcode' => 'C-EMPTY', 'model_id' => $this->meter->id]);
    $component = Livewire::test(WarehouseTransferApp::class);

    $component->call('scanBarcode', $device->barcode)
        ->assertReturned(['found' => true, 'item_id' => $this->meter->id, 'amount' => 1]);
    $component->call('scanBarcode', ' C-BOX-1 ')
        ->assertReturned(['found' => true, 'item_id' => $this->threePhase->id, 'amount' => 3]);
    $component->call('scanBarcode', 'C-EMPTY')
        ->assertReturned(['found' => true, 'item_id' => $this->meter->id, 'amount' => 1]);
    $component->call('scanBarcode', 'C-MISSING')->assertReturned(['found' => false]);
    $component->call('scanBarcode', 'UNKNOWN-BARCODE')->assertReturned(['found' => false]);
});

it('imports products and quantities from an Excel file with a header row', function () {
    $path = warehouseTransferSpreadsheet([
        ['№', 'Товар', 'Количество'],
        [1, '1-фазный  ma110p', 10],
        [2, $this->threePhase->id, 5],
        [3, 'Неизвестный счётчик', 2],
        [4, '80A 3-Фазный MA309P', 0],
        [null, null, null],
        [6, '80A 3-Фазный MA309P', 2.5],
    ]);

    Livewire::test(WarehouseTransferApp::class)
        ->set('importFile', UploadedFile::fake()->createWithContent('transfer.xlsx', file_get_contents($path)))
        ->call('importItems')
        ->assertReturned([
            'rows' => [
                ['item_id' => $this->meter->id, 'amount' => 10],
                ['item_id' => $this->threePhase->id, 'amount' => 5],
            ],
            'skipped' => [
                'Строка 4: товар «Неизвестный счётчик» не найден',
                'Строка 5: некорректное количество для «80A 3-Фазный MA309P»',
                'Строка 7: некорректное количество для «80A 3-Фазный MA309P»',
            ],
        ])
        ->assertSet('importFile', null);
});

it('reads the first two columns of a sheet without a header row', function () {
    $path = warehouseTransferSpreadsheet([
        ['1-Фазный MA110P', 3],
        ['80A 3-Фазный MA309P', '4'],
    ]);

    expect(ReadWarehouseTransferImport::run($path))->toBe([
        'rows' => [
            ['item_id' => $this->meter->id, 'amount' => 3],
            ['item_id' => $this->threePhase->id, 'amount' => 4],
        ],
        'skipped' => [],
    ]);
});

it('rejects an import file that is not a spreadsheet', function () {
    Livewire::test(WarehouseTransferApp::class)
        ->set('importFile', UploadedFile::fake()->create('passport.pdf', 10, 'application/pdf'))
        ->call('importItems')
        ->assertReturned(['errors' => ['importFile' => ['Поддерживаются только файлы Excel (xlsx, xls) и CSV.']]])
        ->assertSet('importFile', null);
});
