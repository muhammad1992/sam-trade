<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Actions\CalculateWarehouseBalanceFromDate;
use Modules\Inventory\Export\InventoryTableExport;
use Modules\Inventory\Filament\Resources\OutFlowResource\Pages\ListOutFlows;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\ListReceipts;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages\ListWarehouseBalances;
use Modules\Inventory\Livewire\OutflowsApp;
use Modules\Inventory\Livewire\ReceiptsApp;
use Modules\Inventory\Livewire\WarehouseBalancesApp;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Models\Order;
use Modules\Trade\Models\OrderItem;
use Modules\Trade\Services\DeviceStatusService;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    foreach ([Currency::UZS_ID => 'сум', Currency::USD_ID => '$'] as $id => $name) {
        $currency = new Currency(['name' => $name, 'code' => $id === Currency::UZS_ID ? 'uzs' : 'usd']);
        $currency->id = $id;
        $currency->save();
    }

    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->allowAll = true;
    Gate::before(fn (): ?bool => $this->allowAll ? true : null);

    $this->warehouse = Warehouse::factory()->create(['name' => 'Склад Офис Паст']);
    $this->otherWarehouse = Warehouse::factory()->create(['name' => 'Склад Офис Боло']);
    $this->category = GoodCategory::factory()->create(['name' => 'KAIFA']);
    $this->good = GoodFactory::new()->create([
        'name' => '1-Фазный MA110P',
        'category_id' => $this->category->id,
        'units_per_package' => 10,
        'min_stock' => 5,
        'cost' => 1000,
        'currency_id' => Currency::UZS_ID,
    ]);
    $this->usdGood = GoodFactory::new()->create(['name' => 'AJ-102 Концентратор', 'category_id' => null, 'cost' => 25, 'currency_id' => Currency::USD_ID]);
});

function warehouseBalance(Warehouse $warehouse, int $itemId, float $amount, string $date): WarehouseBalance
{
    return WarehouseBalance::query()->create(['warehouse_id' => $warehouse->id, 'item_id' => $itemId, 'amount' => $amount, 'date' => $date]);
}

function quietReceipt(array $attributes): Receipt
{
    return Receipt::withoutEvents(fn (): Receipt => Receipt::factory()->create($attributes));
}

function sale(array $orderAttributes, array $itemAttributes): OrderItem
{
    $order = Order::withoutEvents(fn (): Order => Order::query()->create([
        'currency_id' => Currency::USD_ID,
        'warehouse_id' => $itemAttributes['warehouse_id'],
        ...$orderAttributes,
    ]));

    return OrderItem::withoutEvents(fn (): OrderItem => OrderItem::query()->create(['order_id' => $order->id, ...$itemAttributes]));
}

it('renders the warehouse pages as Mingle apps under the Склад breadcrumb', function (string $page, string $app, string $title): void {
    $component = Livewire::test($page)
        ->assertSuccessful()
        ->assertSeeLivewire($app)
        ->assertDontSeeHtml('class="fi-header-heading"');

    expect($component->instance()->getBreadcrumbs())->toBe(['Склад', $title])
        ->and($component->instance()->getCachedHeaderActions())->toBeEmpty();
})->with([
    'balances' => [ListWarehouseBalances::class, WarehouseBalancesApp::class, 'Остаток'],
    'receipts' => [ListReceipts::class, ReceiptsApp::class, 'Приход'],
    'outflows' => [ListOutFlows::class, OutflowsApp::class, 'Расход'],
]);

it('forbids the warehouse pages and their data without the view permission', function (string $page, string $app, string $permission): void {
    $this->allowAll = false;

    Livewire::test($page)->assertForbidden();
    Livewire::test($app)->assertForbidden();

    $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    Livewire::test($page)->assertSuccessful();
})->with([
    'balances' => [ListWarehouseBalances::class, WarehouseBalancesApp::class, 'ViewAny:WarehouseBalance'],
    'receipts' => [ListReceipts::class, ReceiptsApp::class, 'ViewAny:Receipt'],
    'outflows' => [ListOutFlows::class, OutflowsApp::class, 'ViewAny:OutFlow'],
]);

it('lists the latest balance of each product per warehouse with its min-stock status', function (): void {
    warehouseBalance($this->warehouse, $this->good->id, 40, '2026-11-01');
    warehouseBalance($this->warehouse, $this->good->id, 23, '2026-11-10');
    warehouseBalance($this->otherWarehouse, $this->good->id, 5, '2026-11-10');
    warehouseBalance($this->otherWarehouse, $this->usdGood->id, 0, '2026-11-12');

    $rows = collect(app(WarehouseBalancesApp::class)->mingleData()['rows'])->keyBy('key');

    expect($rows)->toHaveCount(3)
        ->and($rows["{$this->warehouse->id}-{$this->good->id}"])->toMatchArray([
            'amount' => 23.0,
            'category_name' => 'KAIFA',
            'warehouse_name' => 'Склад Офис Паст',
            'min_stock' => 5,
            'package_breakdown' => '2 коробки + 3 шт',
            'status' => 'in_stock',
        ])
        ->and($rows["{$this->otherWarehouse->id}-{$this->good->id}"]['status'])->toBe('low')
        ->and($rows["{$this->otherWarehouse->id}-{$this->usdGood->id}"])->toMatchArray([
            'status' => 'out',
            'package_breakdown' => null,
            'category_id' => null,
        ]);
});

it('treats products without a minimum as either in stock or out of stock', function (float $amount, string $status): void {
    warehouseBalance($this->warehouse, $this->usdGood->id, $amount, '2026-11-10');

    expect(app(WarehouseBalancesApp::class)->loadRows()[0]['status'])->toBe($status);
})->with([
    'one left' => [1, 'in_stock'],
    'none' => [0, 'out'],
    'negative' => [-2, 'out'],
]);

it('recalculates balances from the page and tells the app to reload', function (): void {
    CalculateWarehouseBalanceFromDate::mock()->shouldReceive('handle')->once();

    Livewire::test(ListWarehouseBalances::class)
        ->callAction('recalculate')
        ->assertNotified('Остатки пересчитаны')
        ->assertDispatched('inventory-records-changed');
});

it('exports the requested balance rows in the order shown', function (): void {
    Excel::fake();
    warehouseBalance($this->warehouse, $this->good->id, 23, '2026-11-10');
    warehouseBalance($this->otherWarehouse, $this->usdGood->id, 0, '2026-11-10');

    Livewire::test(WarehouseBalancesApp::class)->call('exportBalances', [
        "{$this->otherWarehouse->id}-{$this->usdGood->id}",
        "{$this->warehouse->id}-{$this->good->id}",
        '999-999',
    ]);

    Excel::assertDownloaded('ostatok-'.today()->format('Y-m-d').'.xlsx', fn (InventoryTableExport $export): bool => $export->array() === [
        [1, null, 'AJ-102 Концентратор', 0.0, null, 'Склад Офис Боло', 'Нет в наличии'],
        [2, 'KAIFA', '1-Фазный MA110P', 23.0, '2 коробки + 3 шт', 'Склад Офис Паст', 'В наличии'],
    ]);
});

it('loads receipts of the period with document numbers, boxes and money in the product currency', function (): void {
    $receipt = quietReceipt(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12', 'amount' => 312, 'cost' => 2350000, 'note' => 'Партия № KA-202']);
    $usdReceipt = quietReceipt(['warehouse_id' => $this->otherWarehouse->id, 'item_id' => $this->usdGood->id, 'date' => '2026-11-01', 'amount' => 4, 'cost' => 25.5]);
    quietReceipt(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-10-31', 'amount' => 1, 'cost' => 1]);

    $rows = collect(app(ReceiptsApp::class)->loadRows('2026-11-01', '2026-11-30'));

    expect($rows->pluck('id')->all())->toBe([$receipt->id, $usdReceipt->id])
        ->and($rows[0])->toMatchArray([
            'number' => 'ПР-'.str_pad((string) $receipt->id, 5, '0', STR_PAD_LEFT),
            'date' => '2026-11-12',
            'category_name' => 'KAIFA',
            'amount' => 312.0,
            'boxes' => 31,
            'package_breakdown' => '31 коробка + 2 шт',
            'price' => 2350000.0,
            'currency_id' => Currency::UZS_ID,
            'currency' => 'сум',
            'total' => 733200000.0,
            'note' => 'Партия № KA-202',
            'can_delete' => true,
        ])
        ->and($rows[0]['edit_url'])->toContain("/{$receipt->id}/batch-edit")
        ->and($rows[1])->toMatchArray(['boxes' => 0, 'package_breakdown' => null, 'currency' => '$', 'total' => 102.0]);
});

it('rejects an inverted receipt period', function (): void {
    Livewire::test(ReceiptsApp::class)
        ->call('loadRows', '2026-11-30', '2026-11-01')
        ->assertHasErrors('date_to');
});

it('hides receipt edit and delete links without those permissions', function (): void {
    $this->allowAll = false;
    $this->user->givePermissionTo(Permission::findOrCreate('ViewAny:Receipt', 'web'));
    quietReceipt(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12']);

    $data = app(ReceiptsApp::class)->mingleData();
    $row = app(ReceiptsApp::class)->loadRows('2026-11-01', '2026-11-30')[0];

    expect($row['edit_url'])->toBeNull()
        ->and($row['can_delete'])->toBeFalse()
        ->and($data['can'])->toBe(['create' => false, 'merge' => false, 'delete_any' => false])
        ->and($data['urls']['batch'])->toBeNull();
});

it('passes product and warehouse links from the query string to the movement apps', function (string $page): void {
    Livewire::withQueryParams(['item' => $this->good->id, 'warehouse' => $this->warehouse->id])
        ->test($page)
        ->assertSet('itemId', $this->good->id)
        ->assertSet('warehouseId', $this->warehouse->id);

    Livewire::withQueryParams(['item' => 'abc'])->test($page)->assertSet('itemId', null);
})->with([
    'receipts' => [ListReceipts::class],
    'outflows' => [ListOutFlows::class],
]);

it('deletes a receipt through the page action and reloads the app', function (): void {
    $receipt = Receipt::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12', 'amount' => 3]);

    Livewire::test(ListReceipts::class)
        ->callAction('delete', arguments: ['record' => $receipt->id])
        ->assertDispatched('inventory-records-changed');

    expect($receipt->fresh()->trashed())->toBeTrue();
});

it('ignores page actions for records that no longer exist', function (string $page, string $action): void {
    Livewire::test($page)->assertActionHidden($action, ['record' => 999999]);
})->with([
    'receipt delete' => [ListReceipts::class, 'delete'],
    'outflow edit' => [ListOutFlows::class, 'edit'],
    'outflow delete' => [ListOutFlows::class, 'delete'],
]);

it('deletes only the selected receipts and keeps stock in sync', function (): void {
    $attributes = ['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12', 'amount' => 3, 'cost' => 1000];
    $selected = Receipt::factory()->count(2)->create($attributes);
    $kept = Receipt::factory()->create($attributes);

    Livewire::test(ListReceipts::class)
        ->callAction('deleteSelected', arguments: ['ids' => $selected->modelKeys()])
        ->assertNotified('Удалено приходов: 2')
        ->assertDispatched('inventory-records-changed');

    expect(Receipt::query()->pluck('id')->all())->toBe([$kept->id])
        ->and((float) WarehouseBalance::query()->sole()->amount)->toBe(3.0);
});

it('hides bulk deletion without the delete permission', function (string $page, string $permission): void {
    $this->allowAll = false;
    $this->user->givePermissionTo(Permission::findOrCreate($permission, 'web'));

    Livewire::test($page)->assertActionHidden('deleteSelected');
})->with([
    'receipts' => [ListReceipts::class, 'ViewAny:Receipt'],
    'outflows' => [ListOutFlows::class, 'ViewAny:OutFlow'],
]);

it('shows the active serial numbers of a receipt', function (): void {
    $receipt = Receipt::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12']);
    $devices = Device::factory()->count(2)->create(['model_id' => $this->good->id]);
    $statuses = app(DeviceStatusService::class);
    foreach ($devices as $device) {
        $statuses->receive($device, $receipt, 'receive');
        $receipt->devices()->attach($device);
    }
    $statuses->cancelSource($receipt, [$devices->last()->id], 'removed');

    $result = app(ReceiptsApp::class)->receiptDevices($receipt->id);

    expect($result)->toBe([[
        'id' => $devices->first()->id,
        'barcode' => $devices->first()->barcode,
        'factory_number' => $devices->first()->factory_number,
        'status' => DeviceStatusEnum::InStock->label(),
    ]]);
});

it('exports the requested receipts in the order shown', function (): void {
    Excel::fake();
    $first = quietReceipt(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12', 'amount' => 25, 'cost' => 1260000, 'note' => '=SUM(A1)']);
    $second = quietReceipt(['warehouse_id' => $this->otherWarehouse->id, 'item_id' => $this->usdGood->id, 'date' => '2026-11-06', 'amount' => 2, 'cost' => 10, 'note' => null]);

    Livewire::test(ReceiptsApp::class)->call('exportReceipts', [$second->id, $first->id]);

    Excel::assertDownloaded('prixod-'.today()->format('Y-m-d').'.xlsx', function (InventoryTableExport $export) use ($first, $second): bool {
        expect($export->array())->toBe([
            [1, 'ПР-'.str_pad((string) $second->id, 5, '0', STR_PAD_LEFT), '06.11.2026', 'Склад Офис Боло', null, 'AJ-102 Концентратор', 2.0, null, 10.0, '$', 20.0, null],
            [2, 'ПР-'.str_pad((string) $first->id, 5, '0', STR_PAD_LEFT), '12.11.2026', 'Склад Офис Паст', 'KAIFA', '1-Фазный MA110P', 25.0, '2 коробки + 5 шт', 1260000.0, 'сум', 31500000.0, '=SUM(A1)'],
        ])->and($export->headings())->toContain('В коробках', 'Сумма');

        return true;
    });
});

it('loads write-offs and sales of the period, skipping deleted orders', function (): void {
    $writeoff = OutFlow::withoutEvents(fn () => OutFlow::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12', 'amount' => 12, 'note' => 'Брак']));
    $sale = sale(['date' => '2026-11-14', 'note' => 'Клиент'], ['warehouse_id' => $this->otherWarehouse->id, 'item_id' => $this->usdGood->id, 'amount' => 10, 'price' => 28.5]);
    $deleted = sale(['date' => '2026-11-14'], ['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'amount' => 1, 'price' => 1]);
    Order::withoutEvents(fn () => $deleted->order->delete());
    sale(['date' => '2026-10-20'], ['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'amount' => 7, 'price' => 1]);

    $result = app(OutflowsApp::class)->loadRows('2026-11-01', '2026-11-30');
    $rows = collect($result['rows']);

    expect($rows->pluck('key')->all())->toBe(["sale-{$sale->id}", "writeoff-{$writeoff->id}"])
        ->and($rows[0])->toMatchArray([
            'type' => 'sale',
            'number' => 'ЗК-'.str_pad((string) $sale->order_id, 5, '0', STR_PAD_LEFT),
            'order_id' => $sale->order_id,
            'price' => 28.5,
            'currency' => '$',
            'total' => 285.0,
            'note' => 'Клиент',
            'can_update' => false,
            'can_delete' => false,
        ])
        ->and($rows[0]['view_url'])->toContain("/orders/{$sale->order_id}")
        ->and($rows[1])->toMatchArray([
            'type' => 'writeoff',
            'number' => 'РС-'.str_pad((string) $writeoff->id, 5, '0', STR_PAD_LEFT),
            'category_name' => 'KAIFA',
            'price' => 1000.0,
            'currency' => 'сум',
            'total' => 12000.0,
            'view_url' => null,
            'can_update' => true,
            'can_delete' => true,
        ])
        ->and($result['previous'])->toBe([[
            'type' => 'sale',
            'warehouse_id' => $this->warehouse->id,
            'item_id' => $this->good->id,
            'category_id' => $this->category->id,
            'amount' => 7.0,
        ]]);
});

it('edits a write-off in the Filament modal with its category restored', function (): void {
    $outflow = OutFlow::withoutEvents(fn () => OutFlow::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12', 'amount' => 2]));

    Livewire::test(ListOutFlows::class)
        ->mountAction('edit', ['record' => $outflow->id])
        ->assertSchemaStateSet(['category_id' => $this->category->id, 'item_id' => $this->good->id, 'amount' => 2])
        ->fillForm(['amount' => 5])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertDispatched('inventory-records-changed');

    expect($outflow->fresh()->amount)->toBe(5);
});

it('creates a write-off from the page action', function (): void {
    Livewire::test(ListOutFlows::class)
        ->callAction('create', data: [
            'item_id' => $this->good->id,
            'amount' => 3,
            'date' => '2026-11-14',
            'warehouse_id' => $this->warehouse->id,
        ])
        ->assertHasNoActionErrors()
        ->assertDispatched('inventory-records-changed');

    expect(OutFlow::query()->sole())->item_id->toBe($this->good->id)->amount->toBe(3);
});

it('deletes only selected write-offs and never order lines', function (): void {
    $writeoffs = OutFlow::withoutEvents(fn () => OutFlow::factory()->count(2)->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12']));
    $sale = sale(['date' => '2026-11-14'], ['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'amount' => 1, 'price' => 1]);

    Livewire::test(ListOutFlows::class)
        ->callAction('deleteSelected', arguments: ['ids' => [$writeoffs->first()->id, 'x']])
        ->assertNotified('Удалено списаний: 1');

    expect(OutFlow::query()->pluck('id')->all())->toBe([$writeoffs->last()->id])
        ->and($sale->fresh())->not->toBeNull();
});

it('exports the requested outflow rows of both kinds', function (): void {
    Excel::fake();
    $writeoff = OutFlow::withoutEvents(fn () => OutFlow::factory()->create(['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'date' => '2026-11-12', 'amount' => 2, 'note' => null]));
    $sale = sale(['date' => '2026-11-14', 'note' => null, 'currency_id' => Currency::UZS_ID], ['warehouse_id' => $this->warehouse->id, 'item_id' => $this->good->id, 'amount' => 1, 'price' => 2850000]);

    Livewire::test(OutflowsApp::class)->call('exportOutflows', ["writeoff-{$writeoff->id}", "sale-{$sale->id}"]);

    Excel::assertDownloaded('rasxod-'.today()->format('Y-m-d').'.xlsx', fn (InventoryTableExport $export): bool => array_map(fn (array $row): array => [$row[0], $row[9], $row[11]], $export->array()) === [
        [1, 2000.0, 'Списание'],
        [2, 2850000.0, 'Продажа'],
    ]);
});

it('rejects malformed outflow export keys', function (): void {
    Excel::fake();

    Livewire::test(OutflowsApp::class)
        ->call('exportOutflows', ['payment-1'])
        ->assertHasErrors('keys.0')
        ->assertNoFileDownloaded();
});
