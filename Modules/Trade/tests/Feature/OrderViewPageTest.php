<?php

use App\Export\TableExport;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Trade\Database\Factories\DeviceFactory;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ViewOrder;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Livewire\OrderViewApp;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Models\Order;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerAccountingHelpers.php';

function orderViewUser(array $abilities = ['ViewAny', 'View', 'Update', 'Delete']): User
{
    $user = User::factory()->create();
    $user->givePermissionTo([
        ...array_map(fn (string $ability): Permission => Permission::findOrCreate($ability.':Order', 'web'), $abilities),
        Permission::findOrCreate('View:Customer', 'web'),
        Permission::findOrCreate('View:OrderPayment', 'web'),
    ]);

    return $user;
}

function orderViewData(Order $order): array
{
    return Livewire::test(OrderViewApp::class, ['orderId' => $order->id])->instance()->mingleData();
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-14 10:00'));
    Filament::setCurrentPanel('trade');
    prepayFixtures();
    $this->actingAs(orderViewUser());
    $this->customer = prepayCustomer('Maqsud aka');
    $this->customer->update(['phone' => '+998907123495', 'inn' => ['301234567'], 'address' => 'Jizzax', 'note' => 'Opt']);
    $this->good->update(['name' => 'AJ-102 Концентратор', 'units_per_package' => 2, 'category_id' => GoodCategory::factory()->create(['name' => 'KAIFA'])->id]);
});

it('renders the Mingle order view under the sales breadcrumbs', function () {
    $sale = prepaySale($this->customer, 15_000_000, '2026-11-13', units: 3);

    Livewire::test(ViewOrder::class, ['record' => $sale->getRouteKey()])
        ->assertSuccessful()
        ->assertSeeLivewire(OrderViewApp::class);

    expect(Livewire::test(ViewOrder::class, ['record' => $sale->getRouteKey()])->instance()->getBreadcrumbs())
        ->toBe([OrderResource::getUrl('index') => 'Продажи', 'Просмотр продажи']);
});

it('forbids the order view without the view permission', function () {
    $sale = prepaySale($this->customer, 1000, '2026-11-13');
    $this->actingAs(orderViewUser(['ViewAny']));

    Livewire::test(ViewOrder::class, ['record' => $sale->getRouteKey()])->assertForbidden();
    Livewire::test(OrderViewApp::class, ['orderId' => $sale->id])->assertForbidden();
});

it('supplies the order, its customer, finances and goods', function () {
    $sale = prepaySale($this->customer, 15_000_000, '2026-11-13', units: 3);
    $sale->update(['note' => 'Доставка до обеда', 'discount' => 500_000, 'status' => OrderStatusesEnum::COMPLETED]);
    prepayPayment($this->customer, 4_000_000, '2026-11-13', $sale);
    $sale->refresh();

    $data = orderViewData($sale);

    expect($data['order'])->toMatchArray([
        'id' => $sale->id,
        'number' => 'Заказ #'.$sale->id,
        'date' => '2026-11-13',
        'created_at' => '2026-11-14 10:00',
        'status' => OrderStatusesEnum::COMPLETED->value,
        'status_label' => OrderStatusesEnum::COMPLETED->label(),
        'note' => 'Доставка до обеда',
        'currency' => 'UZS',
        'warehouses' => [$this->warehouse->name],
        'total_amount' => 15_000_000.0,
        'discount' => 500_000.0,
        'total' => 14_500_000.0,
        'paid' => 4_000_000.0,
        'paid_from_account' => 0.0,
        'debt' => 10_500_000.0,
    ])
        ->and($data['customer'])->toBe([
            'name' => 'Maqsud aka',
            'phone' => '+998907123495',
            'inn' => ['301234567'],
            'address' => 'Jizzax',
            'note' => 'Opt',
            'url' => CustomerResource::getUrl('view', ['record' => $this->customer]),
        ])
        ->and($data['items'])->toBe([[
            'id' => $sale->items->first()->id,
            'category' => 'KAIFA',
            'good' => 'AJ-102 Концентратор',
            'amount' => 3.0,
            'package_breakdown' => '1 коробка + 1 шт',
            'price' => 5_000_000.0,
            'sum' => 15_000_000.0,
        ]])
        ->and($data['urls'])->toBe([
            'index' => OrderResource::getUrl('index'),
            'edit' => OrderResource::getUrl('barcode-edit', ['record' => $sale]),
            'receipt' => route('orders.receipt', $sale),
        ])
        ->and($data['can'])->toBe(['delete' => true]);
});

it('lists the order payments, the customer payments spent on it and the change', function () {
    $prepayment = prepayPayment($this->customer, 2_000_000, '2026-11-10');
    $sale = prepaySale($this->customer, 6_000_000, '2026-11-12');
    $payment = prepayPayment($this->customer, 4_100_000, '2026-11-13', $sale);
    prepayChange($sale, 100_000, '2026-11-13');
    $otherSale = prepaySale(prepayCustomer('Ozod aka'), 1_000_000, '2026-11-13');

    $data = orderViewData($sale->refresh());

    expect(collect($data['payments'])->map(fn (array $row): array => [$row['kind'], $row['date'], $row['payment_id'], $row['amount'], $row['cashbox']])->all())->toBe([
        [OrderViewApp::PAYMENT_ACCOUNT, '2026-11-10', $prepayment->id, 2_000_000.0, $this->cashbox->name],
        [OrderViewApp::PAYMENT_ORDER, '2026-11-13', $payment->id, 4_100_000.0, $this->cashbox->name],
        [OrderViewApp::PAYMENT_CHANGE, '2026-11-13', null, 100_000.0, $this->cashbox->name],
    ])
        ->and($data['payments'][1]['payment_url'])->toBe(PaymentResource::getUrl('view', ['record' => $payment]))
        ->and($data['order']['paid_from_account'])->toBe(2_000_000.0)
        ->and(orderViewData($otherSale)['payments'])->toBe([]);
});

it('lists the devices sold in the order once each', function () {
    $sale = prepaySale($this->customer, 1000, '2026-11-13', units: 2);
    $model = GoodFactory::new()->create(['name' => 'MA110P']);
    $devices = collect(['47803107', '47803100'])->map(fn (string $barcode) => DeviceFactory::new()->create(['barcode' => $barcode, 'model_id' => $model->id]));
    $sale->items->first()->devices()->attach($devices->pluck('id'));

    expect(orderViewData($sale)['devices'])->toBe([
        ['id' => $devices[1]->id, 'barcode' => '47803100', 'good' => 'MA110P', 'status' => $devices[1]->status->label()],
        ['id' => $devices[0]->id, 'barcode' => '47803107', 'good' => 'MA110P', 'status' => $devices[0]->status->label()],
    ]);
});

it('shows an order without a customer', function () {
    $sale = Order::withoutEvents(fn (): Order => Order::query()->create([
        'warehouse_id' => $this->warehouse->id,
        'currency_id' => 1,
        'status' => OrderStatusesEnum::NEW,
        'date' => '2026-11-13',
    ]));

    $data = orderViewData($sale);

    expect($data['customer'])->toBeNull()
        ->and($data['order']['paid_from_account'])->toBe(0.0)
        ->and($data['items'])->toBe([])
        ->and($data['devices'])->toBe([]);
});

it('offers editing and deleting only to users allowed to', function () {
    $sale = prepaySale($this->customer, 1000, '2026-11-13');
    $this->actingAs(orderViewUser(['ViewAny', 'View']));

    $data = orderViewData($sale);

    expect($data['urls']['edit'])->toBeNull()
        ->and($data['can']['delete'])->toBeFalse();

    Livewire::test(ViewOrder::class, ['record' => $sale->getRouteKey()])->assertActionHidden('delete');
});

it('deletes the order from its view and returns to the sales', function () {
    $sale = prepaySale($this->customer, 1000, '2026-11-13');

    Livewire::test(ViewOrder::class, ['record' => $sale->getRouteKey()])
        ->callAction('delete')
        ->assertRedirect(OrderResource::getUrl('index'));

    expect($sale->fresh()->trashed())->toBeTrue();
});

it('exports the order goods with their totals', function () {
    Excel::fake();
    $sale = prepaySale($this->customer, 15_000_000, '2026-11-13', units: 3);

    Livewire::test(OrderViewApp::class, ['orderId' => $sale->id])->call('exportOrder');

    Excel::assertDownloaded('prodazha-'.$sale->id.'.xlsx', fn (TableExport $export): bool => $export->array() === [
        [1, 'KAIFA', 'AJ-102 Концентратор', 3.0, '1 коробка + 1 шт', 5_000_000.0, 15_000_000.0],
        ['', '', 'Итого', 3.0, '', '', 15_000_000.0],
    ]);
});
