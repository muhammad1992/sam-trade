<?php

use App\Export\TableExport;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Trade\Database\Factories\DeviceFactory;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Filament\Resources\GoodResource\Pages\ListGoods;
use Modules\Trade\Livewire\GoodsApp;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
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

    $this->category = GoodCategory::factory()->create(['name' => 'Счётчик']);
    $this->meter = GoodFactory::new()->create([
        'name' => '1-фазный MA110P',
        'category_id' => $this->category->id,
        'description' => 'PLC, P Link',
        'units_per_package' => 10,
        'min_stock' => 5,
        'cost' => 1110000,
        'price' => 1210000,
        'currency_id' => Currency::UZS_ID,
        'sort_order' => 1,
        'status' => true,
    ]);
    $this->hub = GoodFactory::new()->create([
        'name' => 'AJ-102 Концентратор',
        'category_id' => null,
        'cost' => 25,
        'price' => 40,
        'currency_id' => Currency::USD_ID,
        'sort_order' => 2,
        'status' => false,
    ]);
});

function goodsPageBalance(Warehouse $warehouse, Good $good, float $amount, string $date): void
{
    WarehouseBalance::query()->create(['warehouse_id' => $warehouse->id, 'item_id' => $good->id, 'amount' => $amount, 'date' => $date]);
}

function goodsPagePermissions(User $user, array $permissions): void
{
    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
}

it('renders the goods page as a Mingle app under the Данные breadcrumb', function (): void {
    $component = Livewire::test(ListGoods::class)
        ->assertSuccessful()
        ->assertSeeLivewire(GoodsApp::class)
        ->assertDontSeeHtml('class="fi-header-heading"');

    expect($component->instance()->getBreadcrumbs())->toBe(['Данные', 'Товары'])
        ->and($component->instance()->getCachedHeaderActions())->toBeEmpty();
});

it('forbids the goods page and its data without the view permission', function (): void {
    $this->allowAll = false;

    Livewire::test(ListGoods::class)->assertForbidden();
    Livewire::test(GoodsApp::class)->assertForbidden();

    goodsPagePermissions($this->user, ['ViewAny:Good']);
    Livewire::test(ListGoods::class)->assertSuccessful();
});

it('lists every good with its stock summed over the latest warehouse balances', function (): void {
    $office = Warehouse::factory()->create(['name' => 'Склад Офис']);
    $shop = Warehouse::factory()->create(['name' => 'Магазин']);
    goodsPageBalance($office, $this->meter, 40, '2026-11-01');
    goodsPageBalance($office, $this->meter, 23, '2026-11-10');
    goodsPageBalance($shop, $this->meter, 4, '2026-11-12');

    $rows = collect(app(GoodsApp::class)->mingleData()['rows'])->keyBy('id');

    expect($rows->keys()->all())->toBe([$this->meter->id, $this->hub->id])
        ->and($rows[$this->meter->id])->toMatchArray([
            'name' => '1-фазный MA110P',
            'category_name' => 'Счётчик',
            'currency' => 'сум',
            'cost' => 1110000.0,
            'price' => 1210000.0,
            'status' => true,
            'stock' => 27.0,
            'boxes' => 2,
            'package_breakdown' => '2 коробки + 7 шт',
            'availability' => 'in_stock',
            'warehouses' => [
                ['id' => $shop->id, 'name' => 'Магазин', 'amount' => 4.0],
                ['id' => $office->id, 'name' => 'Склад Офис', 'amount' => 23.0],
            ],
            'can_update' => true,
            'can_delete' => true,
        ])
        ->and($rows[$this->hub->id])->toMatchArray([
            'category_name' => null,
            'currency' => '$',
            'status' => false,
            'stock' => 0.0,
            'boxes' => null,
            'availability' => 'out',
            'warehouses' => [],
        ]);
});

it('marks a good as running out when its total stock reaches the minimum', function (): void {
    goodsPageBalance(Warehouse::factory()->create(), $this->meter, 5, '2026-11-10');

    expect(app(GoodsApp::class)->loadRows()[0]['availability'])->toBe('low');
});

it('switches the good status only with the update permission', function (): void {
    Livewire::test(GoodsApp::class)->call('toggleStatus', $this->hub->id, true)->assertReturned(true);
    expect($this->hub->fresh()->status)->toBeTruthy();

    $this->allowAll = false;
    goodsPagePermissions($this->user, ['ViewAny:Good']);

    Livewire::test(GoodsApp::class)->call('toggleStatus', $this->meter->id, false)->assertForbidden();
    expect($this->meter->fresh()->status)->toBeTruthy();
});

it('exports the requested goods in the order shown', function (): void {
    Excel::fake();
    goodsPageBalance(Warehouse::factory()->create(), $this->meter, 27, '2026-11-10');

    Livewire::test(GoodsApp::class)->call('exportGoods', [$this->hub->id, $this->meter->id, 999999]);

    Excel::assertDownloaded('tovary-'.today()->format('Y-m-d').'.xlsx', fn (TableExport $export): bool => $export->array() === [
        [1, $this->hub->id, null, 'AJ-102 Концентратор', '$', 25.0, 40.0, 0.0, null, null, 'Нет в наличии', null, 'Нет'],
        [2, $this->meter->id, 'Счётчик', '1-фазный MA110P', 'сум', 1110000.0, 1210000.0, 27.0, '2 коробки + 7 шт', 5, 'В наличии', 'PLC, P Link', 'Да'],
    ]);
});

it('creates a good from the page action with the category picker of the form', function (): void {
    Livewire::test(ListGoods::class)
        ->mountAction('create')
        ->assertSchemaComponentExists('category_id', checkComponentUsing: fn (Select $field): bool => $field->isSearchable() && $field->hasCreateOptionActionFormSchema())
        ->assertSchemaComponentExists('description')
        ->fillForm([
            'name' => 'MA309P',
            'category_id' => $this->category->id,
            'currency_id' => Currency::UZS_ID,
            'cost' => 2280000,
            'price' => 2480000,
            'sort_order' => 3,
            'status' => true,
        ])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertDispatched('list-page-records-changed');

    expect(Good::query()->where('name', 'MA309P')->sole()->category_id)->toBe($this->category->id);
});

it('edits a good in the Filament modal', function (): void {
    Livewire::test(ListGoods::class)
        ->mountAction('edit', ['record' => $this->meter->id])
        ->assertSchemaStateSet(['name' => '1-фазный MA110P', 'min_stock' => 5])
        ->fillForm(['price' => 1300000, 'min_stock' => 8])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertDispatched('list-page-records-changed');

    expect((float) $this->meter->fresh()->price)->toBe(1300000.0)
        ->and($this->meter->fresh()->min_stock)->toBe(8);
});

it('keeps a good that devices still use instead of failing the deletion', function (): void {
    DeviceFactory::new()->create(['model_id' => $this->meter->id]);

    Livewire::test(ListGoods::class)
        ->callAction('delete', arguments: ['record' => $this->meter->id])
        ->assertNotified('Товар используется в документах или устройствах и не может быть удалён');

    Livewire::test(ListGoods::class)
        ->callAction('delete', arguments: ['record' => $this->hub->id])
        ->assertDispatched('list-page-records-changed');

    expect(Good::query()->pluck('id')->all())->toBe([$this->meter->id]);
});

it('deletes the selected goods that are not in use', function (): void {
    DeviceFactory::new()->create(['model_id' => $this->meter->id]);

    Livewire::test(ListGoods::class)
        ->callAction('deleteSelected', arguments: ['ids' => [$this->meter->id, $this->hub->id]])
        ->assertNotified('Удалено товаров: 1')
        ->assertDispatched('list-page-records-changed');

    expect(Good::query()->pluck('id')->all())->toBe([$this->meter->id]);
});

it('hides bulk deletion without the delete permission', function (): void {
    $this->allowAll = false;
    goodsPagePermissions($this->user, ['ViewAny:Good']);

    Livewire::test(ListGoods::class)->assertActionHidden('deleteSelected');
    expect(app(GoodsApp::class)->mingleData()['can'])->toBe(['create' => false, 'delete_any' => false]);
});

it('ignores page actions for goods that no longer exist', function (string $action): void {
    Livewire::test(ListGoods::class)->assertActionHidden($action, ['record' => 999999]);
})->with(['edit', 'delete']);
