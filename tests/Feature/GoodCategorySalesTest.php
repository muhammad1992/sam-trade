<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Pages\EditOrder;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ViewOrder;
use Modules\Trade\Filament\Resources\OrderResource\RelationManagers\ItemsRelationManager;
use Modules\Trade\Livewire\OrderBarcodeApp;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Models\Order;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();
    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    foreach (['ViewAny:Order', 'View:Order', 'Create:Good'] as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
    $this->actingAs($user);
    $this->warehouse = Warehouse::factory()->create();
    $this->category = GoodCategory::factory()->create(['name' => 'Meters']);
    $this->otherCategory = GoodCategory::factory()->create(['name' => 'Parts']);
    $this->good = GoodFactory::new()->create(['category_id' => $this->category->id]);
    $this->otherGood = GoodFactory::new()->create(['category_id' => $this->otherCategory->id]);
});

function categorySalesOrder(array $goods, Warehouse $warehouse): Order
{
    $order = Order::create([
        'date' => today(), 'warehouse_id' => $warehouse->id,
        'currency_id' => Currency::UZS_ID, 'status' => OrderStatusesEnum::NEW,
    ]);
    foreach ($goods as $good) {
        $order->items()->create(['item_id' => $good->id, 'warehouse_id' => $warehouse->id, 'amount' => 1, 'price' => 100]);
    }

    return $order->fresh();
}

it('shows distinct categories and filters a sale by any of its products', function () {
    $mixed = categorySalesOrder([$this->good, $this->otherGood, $this->good], $this->warehouse);
    $other = categorySalesOrder([$this->otherGood], $this->warehouse);
    $uncategorized = categorySalesOrder([GoodFactory::new()->create(['category_id' => null])], $this->warehouse);

    Livewire::test(ListOrders::class)
        ->assertTableColumnStateSet('categories', ['Meters', 'Parts'], record: $mixed)
        ->assertTableColumnStateSet('categories', null, record: $uncategorized)
        ->filterTable('category_id', $this->category->id)
        ->assertCanSeeTableRecords([$mixed])
        ->assertCanNotSeeTableRecords([$other, $uncategorized])
        ->resetTableFilters()
        ->assertCanSeeTableRecords([$mixed, $other, $uncategorized]);
});

it('shows and filters categories within the sale product table', function () {
    $order = categorySalesOrder([$this->good, $this->otherGood], $this->warehouse);
    $items = $order->items;

    Livewire::test(ItemsRelationManager::class, ['ownerRecord' => $order, 'pageClass' => ViewOrder::class])
        ->assertTableColumnStateSet('item.category.name', 'Meters', record: $items[0])
        ->filterTable('category_id', $this->category->id)
        ->assertCanSeeTableRecords([$items[0]])
        ->assertCanNotSeeTableRecords([$items[1]]);
});

it('supplies product categories to the barcode sale form', function () {
    $data = app(OrderBarcodeApp::class)->mingleData();
    $good = collect($data['goods'])->firstWhere('id', $this->good->id);

    expect($data['canCreateGood'])->toBeTrue()
        ->and(collect($data['categories'])->firstWhere('id', $this->category->id)['name'])->toBe('Meters')
        ->and($good['category_id'])->toBe($this->category->id)
        ->and($good['category_name'])->toBe('Meters');
});

it('supplies cashbox categories and uncategorized cashboxes to barcode payments and changes', function () {
    $category = CashboxCategory::factory()->create(['name' => 'Retail']);
    $otherCategory = CashboxCategory::factory()->create(['name' => 'Bank']);
    $cashbox = Cashbox::factory()->create(['category_id' => $category->id]);
    $uncategorized = Cashbox::factory()->create(['category_id' => null]);

    $data = app(OrderBarcodeApp::class)->mingleData();
    $cashboxes = collect($data['cashboxes'])->keyBy('id');

    expect($data['cashboxCategories'])->toBe([
        ['id' => $otherCategory->id, 'name' => 'Bank'],
        ['id' => $category->id, 'name' => 'Retail'],
    ])
        ->and($cashboxes[$cashbox->id])->toBe(['id' => $cashbox->id, 'name' => $cashbox->name, 'category_id' => $category->id])
        ->and($cashboxes[$uncategorized->id]['category_id'])->toBeNull();
});

it('creates a product with a category from the barcode sale form', function () {
    $result = app(OrderBarcodeApp::class)->createItem([
        'name' => 'New meter', 'currency_id' => Currency::UZS_ID, 'category_id' => $this->category->id,
    ]);

    expect($result['success'])->toBeTrue()
        ->and($result['good']['category_id'])->toBe($this->category->id)
        ->and($result['good']['category_name'])->toBe('Meters')
        ->and(Good::find($result['good']['id'])->category_id)->toBe($this->category->id);
});

it('rejects nonexistent categories when creating a product', function () {
    $result = app(OrderBarcodeApp::class)->createItem([
        'name' => 'Invalid meter', 'currency_id' => Currency::UZS_ID, 'category_id' => 999999,
    ]);

    expect($result['success'])->toBeFalse()
        ->and(Good::where('name', 'Invalid meter')->exists())->toBeFalse();
});

it('requires product creation permission for inline creation', function () {
    $this->actingAs(User::factory()->create());

    Livewire::test(OrderBarcodeApp::class)
        ->call('createItem', ['name' => 'Denied', 'currency_id' => Currency::UZS_ID, 'category_id' => $this->category->id])
        ->assertForbidden();
});

it('restores and filters categories independently in existing sale rows', function () {
    $this->actingAs(User::factory()->create());
    Gate::before(fn (): bool => true);
    $order = categorySalesOrder([$this->good, $this->otherGood], $this->warehouse);

    $component = Livewire::test(EditOrder::class, ['record' => $order->id]);
    $rows = $component->get('data.items');
    $keys = array_keys($rows);
    $first = $keys[0];
    $second = $keys[1];

    expect((int) $rows[$first]['category_id'])->toBe($this->category->id)
        ->and((int) $rows[$second]['category_id'])->toBe($this->otherCategory->id);

    $component
        ->set("data.items.{$first}.category_id", $this->otherCategory->id)
        ->assertSet("data.items.{$first}.item_id", null)
        ->assertSet("data.items.{$first}.price", null)
        ->assertSet("data.items.{$second}.item_id", $this->otherGood->id);
});

it('limits sale product filter choices and keeps only selections from the new category', function () {
    $uncategorized = GoodFactory::new()->create(['category_id' => null]);
    $component = Livewire::test(ListOrders::class);
    $statePath = $component->instance()->getTableFiltersForm()->getStatePath();
    $options = fn (): array => array_keys($component->instance()->getTableFiltersForm()
        ->getComponentByStatePath('item_ids.item_ids')->getOptions());
    $allIds = [$this->good->id, $this->otherGood->id, $uncategorized->id];

    expect($options())->toEqualCanonicalizing($allIds);

    $component
        ->set("{$statePath}.item_ids.item_ids", [$this->good->id, $this->otherGood->id, $uncategorized->id])
        ->set("{$statePath}.category_id.value", $this->category->id)
        ->assertSet("{$statePath}.item_ids.item_ids", [$this->good->id]);
    expect($options())->toBe([$this->good->id]);

    $component
        ->set("{$statePath}.category_id.value", null)
        ->assertSet("{$statePath}.item_ids.item_ids", [$this->good->id]);
    expect($options())->toEqualCanonicalizing($allIds);

    $component
        ->set("{$statePath}.category_id.value", $this->otherCategory->id)
        ->assertSet("{$statePath}.item_ids.item_ids", []);
    expect($options())->toBe([$this->otherGood->id]);

    $emptyCategory = GoodCategory::factory()->create();
    $component->set("{$statePath}.category_id.value", $emptyCategory->id);
    expect($options())->toBe([]);
});
