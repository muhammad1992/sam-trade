<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Filament\Resources\OutFlowResource\Pages\ListOutFlows;
use Modules\Inventory\Filament\Resources\ReceiptResource\Pages\ListReceipts;
use Modules\Inventory\Filament\Resources\RepairUsedPartResource;
use Modules\Inventory\Filament\Resources\WarehouseBalanceResource\Pages\ListWarehouseBalances;
use Modules\Inventory\Filament\Resources\WarehouseTransferResource\Pages\ListWarehouseTransfers;
use Modules\Inventory\Livewire\BatchReceiptApp;
use Modules\Inventory\Models\OutFlow;
use Modules\Inventory\Models\Receipt;
use Modules\Inventory\Models\Warehouse;
use Modules\Inventory\Models\WarehouseBalance;
use Modules\Inventory\Models\WarehouseTransfer;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
    Filament::setCurrentPanel('trade');
    Gate::before(fn (): bool => true);
    $this->actingAs(User::factory()->create());
    $this->warehouse = Warehouse::factory()->create();
    $this->destination = Warehouse::factory()->create();
    $this->category = GoodCategory::factory()->create(['name' => 'Meters', 'sort_order' => 1]);
    $this->otherCategory = GoodCategory::factory()->create(['name' => 'Parts', 'sort_order' => 2]);
    $this->good = GoodFactory::new()->create(['category_id' => $this->category->id]);
    $this->otherGood = GoodFactory::new()->create(['category_id' => $this->otherCategory->id]);
    $this->uncategorizedGood = GoodFactory::new()->create(['category_id' => null]);
});

it('shows and filters categories on inventory tables', function (string $page, string $model) {
    $records = collect([$this->good, $this->otherGood, $this->uncategorizedGood])->map(function (Good $good) use ($model) {
        $data = ['item_id' => $good->id, 'warehouse_id' => $this->warehouse->id, 'amount' => 3, 'date' => today()];
        if ($model === WarehouseTransfer::class) {
            unset($data['warehouse_id']);
            $data['from_warehouse_id'] = $this->warehouse->id;
            $data['to_warehouse_id'] = $this->destination->id;
        }

        return $model::withoutEvents(fn () => $model === WarehouseBalance::class
            ? $model::create($data)
            : $model::factory()->create($data));
    });

    Livewire::test($page)
        ->assertCanSeeTableRecords($records)
        ->assertTableColumnExists('item.name', fn ($column): bool => $column->getLabel() === 'Товар')
        ->assertTableColumnStateSet('item.category.name', 'Meters', record: $records[0])
        ->assertTableColumnStateSet('item.category.name', null, record: $records[2])
        ->filterTable('category_id', $this->category->id)
        ->assertCanSeeTableRecords([$records[0]])
        ->assertCanNotSeeTableRecords([$records[1], $records[2]])
        ->resetTableFilters()
        ->assertCanSeeTableRecords($records)
        ->searchTable('Meters')
        ->assertCanSeeTableRecords([$records[0]])
        ->assertCanNotSeeTableRecords([$records[1], $records[2]])
        ->searchTable('')
        ->sortTable('item.category.name')
        ->assertCanSeeTableRecords($records);
})->with([
    'receipts' => [ListReceipts::class, Receipt::class],
    'outflows' => [ListOutFlows::class, OutFlow::class],
    'transfers' => [ListWarehouseTransfers::class, WarehouseTransfer::class],
    'balances' => [ListWarehouseBalances::class, WarehouseBalance::class],
]);

it('filters receipt product choices and clears the incompatible product and cost', function () {
    Livewire::test(ListReceipts::class)
        ->mountAction('create')
        ->fillForm(['item_id' => $this->good->id, 'cost' => 123])
        ->fillForm(['category_id' => $this->otherCategory->id])
        ->assertSchemaStateSet(['item_id' => null, 'cost' => null])
        ->assertFormFieldExists('item_id', fn ($field): bool => array_keys($field->getOptions()) === [$this->otherGood->id]);
});

it('saves a receipt using the category only as a product selector', function () {
    Livewire::test(ListReceipts::class)
        ->callAction('create', data: [
            'category_id' => $this->category->id,
            'item_id' => $this->good->id,
            'amount' => 2,
            'cost' => 123,
            'warehouse_id' => $this->warehouse->id,
            'date' => today()->toDateString(),
        ])
        ->assertHasNoActionErrors();

    expect(Receipt::query()->sole()->item_id)->toBe($this->good->id);
});

it('restores the category when editing an existing outflow', function () {
    $outflow = OutFlow::withoutEvents(fn () => OutFlow::factory()->create([
        'item_id' => $this->good->id, 'warehouse_id' => $this->warehouse->id,
    ]));

    Livewire::test(ListOutFlows::class)
        ->mountAction(TestAction::make('edit')->table($outflow))
        ->assertSchemaStateSet(['category_id' => $this->category->id, 'item_id' => $this->good->id]);
});

it('supplies categories and uncategorized goods to the batch receipt form', function () {
    $data = app(BatchReceiptApp::class)->mingleData();
    $goods = collect($data['goods'])->keyBy('id');

    expect($data['categories'])->toBe([['id' => $this->category->id, 'name' => 'Meters'], ['id' => $this->otherCategory->id, 'name' => 'Parts']])
        ->and($goods[$this->good->id]['category_name'])->toBe('Meters')
        ->and($goods[$this->good->id]['category_id'])->toBe($this->category->id)
        ->and($goods[$this->uncategorizedGood->id]['category_id'])->toBeNull();
});

it('combines category and product filters on the outflow table', function () {
    $outflow = OutFlow::withoutEvents(fn () => OutFlow::factory()->create([
        'item_id' => $this->good->id, 'warehouse_id' => $this->warehouse->id,
    ]));

    Livewire::test(ListOutFlows::class)
        ->filterTable('category_id', $this->category->id)
        ->filterTable('type_item', ['item_id' => $this->good->id])
        ->assertCanSeeTableRecords([$outflow])
        ->filterTable('category_id', $this->otherCategory->id)
        ->assertCanNotSeeTableRecords([$outflow]);
});

it('restores the category in the warehouse transfer edit form', function () {
    $transfer = WarehouseTransfer::withoutEvents(fn () => WarehouseTransfer::factory()->create([
        'item_id' => $this->good->id,
        'from_warehouse_id' => $this->warehouse->id,
        'to_warehouse_id' => $this->destination->id,
    ]));

    Livewire::test(ListWarehouseTransfers::class)
        ->mountAction(TestAction::make('edit')->table($transfer))
        ->assertSchemaStateSet(['category_id' => $this->category->id, 'item_id' => $this->good->id])
        ->fillForm(['category_id' => null])
        ->assertSchemaStateSet(['item_id' => $this->good->id])
        ->assertFormFieldExists('item_id', fn ($field): bool => count($field->getOptions()) === 3);
});

it('filters category choices separately for each warehouse transfer row', function () {
    $component = Livewire::test(ListWarehouseTransfers::class)->mountAction('create');
    $component->fillForm([
        'items' => [
            ['category_id' => $this->category->id, 'item_id' => $this->good->id, 'amount' => 1],
            ['category_id' => $this->otherCategory->id, 'item_id' => $this->otherGood->id, 'amount' => 2],
        ],
    ]);
    $component
        ->set('mountedActions.0.data.items.0.category_id', $this->otherCategory->id)
        ->assertSet('mountedActions.0.data.items.0.item_id', null)
        ->assertSet('mountedActions.0.data.items.1.item_id', $this->otherGood->id);
});

it('uses product terminology for the legacy warehouse repair screens', function () {
    expect(RepairUsedPartResource::getNavigationLabel())->toBe('Ремонт б/у товаров')
        ->and(RepairUsedPartResource::getModelLabel())->toBe('Ремонт б/у товара');
});

it('limits the product table filter to its category and restores all choices when cleared', function (string $page, string $productPath) {
    $component = Livewire::test($page);
    $statePath = $component->instance()->getTableFiltersForm()->getStatePath();
    $options = fn (): array => array_keys($component->instance()->getTableFiltersForm()
        ->getComponentByStatePath($productPath)->getOptions());
    $allIds = [$this->good->id, $this->otherGood->id, $this->uncategorizedGood->id];

    expect($options())->toEqualCanonicalizing($allIds);

    $component->set("{$statePath}.category_id.value", $this->category->id);
    expect($options())->toBe([$this->good->id]);

    $component
        ->set("{$statePath}.{$productPath}", $this->good->id)
        ->set("{$statePath}.category_id.value", null)
        ->assertSet("{$statePath}.{$productPath}", $this->good->id);
    expect($options())->toEqualCanonicalizing($allIds);

    $component
        ->set("{$statePath}.category_id.value", $this->category->id)
        ->assertSet("{$statePath}.{$productPath}", $this->good->id)
        ->set("{$statePath}.category_id.value", $this->otherCategory->id)
        ->assertSet("{$statePath}.{$productPath}", null);
    expect($options())->toBe([$this->otherGood->id]);

    $emptyCategory = GoodCategory::factory()->create();
    $component->set("{$statePath}.category_id.value", $emptyCategory->id);
    expect($options())->toBe([]);

    $component->set("{$statePath}.category_id.value", null);
    expect($options())->toEqualCanonicalizing($allIds);
})->with([
    'receipts' => [ListReceipts::class, 'item.item_id'],
    'outflows' => [ListOutFlows::class, 'type_item.item_id'],
    'transfers' => [ListWarehouseTransfers::class, 'type_item.item_id'],
    'balances' => [ListWarehouseBalances::class, 'item_id.item_id'],
]);

it('searches the warehouse balance product filter within the selected category', function () {
    $this->good->update(['name' => 'Счётчик MA110']);
    $this->otherGood->update(['name' => 'Трансформатор 100/5']);

    $component = Livewire::test(ListWarehouseBalances::class);
    $statePath = $component->instance()->getTableFiltersForm()->getStatePath();
    $select = fn () => $component->instance()->getTableFiltersForm()->getComponentByStatePath('item_id.item_id');

    expect($select()->isSearchable())->toBeTrue()
        ->and($select()->isPreloaded())->toBeTrue()
        ->and(array_keys($select()->getSearchResults('трансформатор')))->toBe([$this->otherGood->id])
        ->and($select()->getSearchResults('нет такого товара'))->toBe([]);

    $component->set("{$statePath}.category_id.value", $this->category->id);

    expect($select()->getSearchResults('трансформатор'))->toBe([])
        ->and(array_keys($select()->getSearchResults('счётчик')))->toBe([$this->good->id]);
});
