<?php

use App\Export\TableExport;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\OrderResource\Pages\BarcodeOrderPage;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Livewire\OrdersApp;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Models\Order;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerAccountingHelpers.php';

function ordersPageUser(array $abilities): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(array_map(
        fn (string $ability): Permission => Permission::findOrCreate("{$ability}:Order", 'web'),
        $abilities,
    ));

    return $user;
}

/**
 * @param  list<array{0: Good, 1: float, 2?: Warehouse}>  $lines
 */
function ordersPageSale(array $lines, array $attributes = []): Order
{
    $order = Order::query()->create([
        'date' => '2026-11-10',
        'warehouse_id' => test()->warehouse->id,
        'currency_id' => Currency::UZS_ID,
        'status' => OrderStatusesEnum::NEW,
        ...$attributes,
    ]);

    foreach ($lines as $line) {
        $order->items()->create([
            'item_id' => $line[0]->id,
            'amount' => $line[1],
            'price' => 1000,
            'warehouse_id' => ($line[2] ?? test()->warehouse)->id,
        ]);
    }

    return $order->fresh();
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-14 10:00'));
    Filament::setCurrentPanel('trade');
    prepayFixtures();
    $this->actingAs(ordersPageUser(['ViewAny', 'View', 'Create', 'Update', 'Delete']));
    $this->customer = prepayCustomer('Jalil Jizzax');
    $this->category = GoodCategory::factory()->create(['name' => 'KAIFA']);
    $this->meter = GoodFactory::new()->create(['name' => '1-Фазный MA110P', 'category_id' => $this->category->id]);
    $this->seal = GoodFactory::new()->create(['name' => 'Пломба', 'category_id' => null]);
});

it('renders the Mingle sales page under the trade breadcrumbs', function () {
    Livewire::test(ListOrders::class)
        ->assertSuccessful()
        ->assertSeeLivewire(OrdersApp::class)
        ->assertSet('initialStatus', null);

    expect(OrderResource::getPages()['index']->getPage())->toBe(ListOrders::class)
        ->and((new ListOrders)->getBreadcrumbs())->toBe(['Торговля', 'Продажи']);
});

it('leaves the page heading to the Vue sales list and sale form', function () {
    $sale = ordersPageSale([[$this->meter, 1]]);

    Livewire::test(ListOrders::class)->assertDontSeeHtml('fi-header-heading');
    Livewire::test(BarcodeOrderPage::class)->assertSuccessful()->assertDontSeeHtml('fi-header-heading');
    Livewire::test(BarcodeOrderPage::class, ['record' => $sale->id])->assertSuccessful()->assertDontSeeHtml('fi-header-heading');

    expect((new BarcodeOrderPage)->getTitle())->toBe('Создать продажу');
});

it('forbids the sales page without the view permission', function () {
    $this->actingAs(ordersPageUser(['Create']));

    Livewire::test(ListOrders::class)->assertForbidden();
});

it('opens the status that the sale form redirected to', function (OrderStatusesEnum $status) {
    $tab = ListOrders::getTabKeyForStatus($status);

    expect(ListOrders::statusForTabKey($tab))->toBe($status);

    Livewire::withQueryParams(['tab' => $tab])
        ->test(ListOrders::class)
        ->assertSet('initialStatus', $status->value);
})->with(OrderStatusesEnum::cases());

it('supplies filters, statuses and the create link to the page', function () {
    $data = app(OrdersApp::class)->mingleData();

    expect(collect($data['goods'])->firstWhere('id', $this->meter->id))->toMatchArray(['name' => '1-Фазный MA110P', 'category_id' => $this->category->id])
        ->and($data['categories'])->toBe([['id' => $this->category->id, 'name' => 'KAIFA']])
        ->and($data['statuses'])->toBe([['value' => 1, 'label' => 'Новый'], ['value' => 2, 'label' => 'В обработке'], ['value' => 3, 'label' => 'Завершен']])
        ->and($data['urls']['create'])->toBe(OrderResource::getUrl('barcode-create'))
        ->and($data['can']['delete_any'])->toBeTrue();
});

it('loads the sales of the period with totals, products, warehouses and links', function () {
    $otherWarehouse = Warehouse::factory()->create(['name' => 'Склад Офис Боло']);
    $sale = ordersPageSale([[$this->meter, 3], [$this->seal, 2, $otherWarehouse], [$this->meter, 1, $otherWarehouse]], [
        'customer_id' => $this->customer->id,
        'discount' => 500,
        'status' => OrderStatusesEnum::PROCESSING,
    ]);
    prepayPayment($this->customer, 2000, '2026-11-11', $sale);
    $empty = ordersPageSale([], ['date' => '2026-11-12']);
    ordersPageSale([[$this->seal, 1]], ['date' => '2026-10-25']);

    $result = Livewire::test(OrdersApp::class)->call('loadRows', '2026-11-01', '2026-11-30')->effects['returns'][0];
    $rows = collect($result['rows'])->keyBy('id');

    expect(array_keys($rows->all()))->toBe([$empty->id, $sale->id])
        ->and($result['previous_count'])->toBe(1)
        ->and($rows[$sale->id])->toMatchArray([
            'number' => 'Заказ #'.$sale->id,
            'customer_name' => 'Jalil Jizzax',
            'total' => 5500,
            'paid' => 2000,
            'debt' => 3500,
            'payment_status' => 'partial',
            'positions' => 3,
            'quantity' => 6,
            'products' => [
                ['id' => $this->meter->id, 'name' => '1-Фазный MA110P', 'amount' => 4],
                ['id' => $this->seal->id, 'name' => 'Пломба', 'amount' => 2],
            ],
            'item_ids' => [$this->meter->id, $this->seal->id],
            'category_ids' => [$this->category->id],
            'warehouses' => [$this->warehouse->name, 'Склад Офис Боло'],
            'cashbox_ids' => [$this->cashbox->id],
            'status' => OrderStatusesEnum::PROCESSING->value,
            'status_label' => 'В обработке',
            'view_url' => OrderResource::getUrl('view', ['record' => $sale]),
            'edit_url' => OrderResource::getUrl('barcode-edit', ['record' => $sale]),
            'copy_url' => OrderResource::getUrl('barcode-create', ['copy' => $sale->id]),
            'receipt_url' => route('orders.receipt', $sale),
            'can_delete' => true,
        ])
        ->and($rows[$empty->id])->toMatchArray(['positions' => 0, 'quantity' => 0, 'products' => [], 'warehouses' => [], 'category_ids' => [], 'payment_status' => 'paid']);
});

it('hides row actions the user is not allowed to use', function () {
    ordersPageSale([[$this->meter, 1]]);
    $this->actingAs(ordersPageUser(['ViewAny']));

    $row = Livewire::test(OrdersApp::class)->call('loadRows', '2026-11-01', '2026-11-30')->effects['returns'][0]['rows'][0];

    expect($row)->toMatchArray(['view_url' => null, 'edit_url' => null, 'copy_url' => null, 'can_delete' => false])
        ->and(app(OrdersApp::class)->mingleData()['urls']['create'])->toBeNull();
});

it('exports the requested sales in the order shown', function () {
    Excel::fake();
    $first = ordersPageSale([[$this->meter, 2]], ['customer_id' => $this->customer->id]);
    $second = ordersPageSale([[$this->seal, 1]], ['date' => '2026-11-12']);

    Livewire::test(OrdersApp::class)->call('exportOrders', [$second->id, $first->id]);

    Excel::assertDownloaded('prodazhi-2026-11-14.xlsx', fn (TableExport $export): bool => $export->array() === [
        [1, 'Заказ #'.$second->id, '12.11.2026 10:00', '', 1000.0, 0.0, 1000.0, 'UZS', 1, 1.0, 'Новый', 'Пломба — 1 шт'],
        [2, 'Заказ #'.$first->id, '10.11.2026 10:00', 'Jalil Jizzax', 2000.0, 0.0, 2000.0, 'UZS', 1, 2.0, 'Новый', '1-Фазный MA110P — 2 шт'],
    ]);
});

it('deletes a sale from the page and asks the app to reload', function () {
    $sale = ordersPageSale([[$this->meter, 1]]);

    Livewire::test(ListOrders::class)
        ->callAction('delete', arguments: ['record' => $sale->id])
        ->assertDispatched('list-page-records-changed');

    expect(Order::query()->find($sale->id))->toBeNull();
});

it('deletes the selected sales together with their payments', function () {
    $sales = collect([1, 2])->map(fn (int $amount): Order => ordersPageSale([[$this->meter, $amount]], ['customer_id' => $this->customer->id]));
    $kept = ordersPageSale([[$this->meter, 3]]);
    prepayPayment($this->customer, 1000, '2026-11-11', $sales->first());

    Livewire::test(ListOrders::class)
        ->callAction('deleteSelected', arguments: ['ids' => $sales->pluck('id')->all()])
        ->assertNotified('Удалено продаж: 2')
        ->assertDispatched('list-page-records-changed');

    expect(Order::query()->pluck('id')->all())->toBe([$kept->id])
        ->and($sales->first()->payments()->count())->toBe(0);
});

it('hides deletion and keeps the receipt action for the sale rows', function () {
    $sale = ordersPageSale([[$this->meter, 1]]);
    $this->actingAs(ordersPageUser(['ViewAny']));

    Livewire::test(ListOrders::class)
        ->assertActionHidden('deleteSelected')
        ->assertActionHidden('delete', ['record' => $sale->id])
        ->assertActionVisible('receipt', ['record' => $sale->id]);
});
