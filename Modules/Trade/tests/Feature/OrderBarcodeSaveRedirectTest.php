<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Livewire\OrderBarcodeApp;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Spatie\Permission\Models\Permission;

function barcodeCurrencies(): void
{
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        if (! Currency::find($id)) {
            $currency = new Currency(['name' => $code, 'code' => $code]);
            $currency->id = $id;
            $currency->save();
        }
    }
}

function barcodeSaveData(int $status, int $warehouseId, int $goodId, int $cashboxId): array
{
    return [
        'order_id' => null,
        'date' => now()->format('Y-m-d'),
        'customer_id' => null,
        'warehouse_id' => $warehouseId,
        'currency_id' => Currency::UZS_ID,
        'status' => $status,
        'discount' => 0,
        'note' => '',
        'items' => [
            [
                'item_id' => $goodId,
                'amount' => 1,
                'price' => 2000,
                'warehouse_id' => $warehouseId,
                'barcodes' => '',
            ],
        ],
        'payments' => [],
        'changes' => [],
    ];
}

beforeEach(function () {
    barcodeCurrencies();
    Filament::setCurrentPanel('trade');
});

it('defaults a new barcode order to the lower office warehouse', function (): void {
    Warehouse::factory()->create(['name' => 'Склад Мельничный']);
    $office = Warehouse::factory()->create(['name' => 'Склад Офис Паст']);

    $data = Livewire::test(OrderBarcodeApp::class)->instance()->mingleData();

    expect($data['defaultWarehouseId'])->toBe($office->id);
});

it('saves the order and redirects to the tab matching its status', function (int $status, string $expectedTab) {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);

    $component = Livewire::test(OrderBarcodeApp::class)
        ->call('save', barcodeSaveData($status, $warehouse->id, $good->id, $cashbox->id));

    $order = Order::query()->latest('id')->first();

    expect($order)->not->toBeNull()
        ->and($order->status->value)->toBe($status);

    $component->assertRedirect(OrderResource::getUrl('index', ['tab' => $expectedTab]));
})->with([
    'new' => [OrderStatusesEnum::NEW->value, 'new'],
    'processing' => [OrderStatusesEnum::PROCESSING->value, 'processing'],
    'completed' => [OrderStatusesEnum::COMPLETED->value, 'completed'],
]);

it('creates a customer inline and returns its id and name', function () {
    $component = Livewire::test(OrderBarcodeApp::class)
        ->call('createCustomer', ['name' => 'Иван Петров', 'phone' => '998901112233']);

    $component->assertReturned(fn (array $result): bool => $result['success'] === true
        && $result['customer']['name'] === 'Иван Петров'
        && is_int($result['customer']['id']));

    expect(Customer::query()->where('name', 'Иван Петров')->exists())->toBeTrue();
});

it('rejects inline customer creation without a name', function () {
    Livewire::test(OrderBarcodeApp::class)
        ->call('createCustomer', ['name' => ''])
        ->assertReturned(fn (array $result): bool => $result['success'] === false);
});

it('creates a good inline and returns it converted-ready', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('Create:Good', 'web'));
    $this->actingAs($user);

    $component = Livewire::test(OrderBarcodeApp::class)
        ->call('createItem', [
            'name' => 'Новый счётчик',
            'currency_id' => Currency::USD_ID,
            'cost' => 5,
            'price' => 10,
            'sort_order' => 50,
            'units_per_package' => 6,
            'status' => true,
        ]);

    $component->assertReturned(fn (array $result): bool => $result['success'] === true
        && $result['good']['name'] === 'Новый счётчик'
        && (int) $result['good']['currency_id'] === Currency::USD_ID
        && (int) $result['good']['units_per_package'] === 6);

    $good = Good::query()->where('name', 'Новый счётчик')->first();
    expect($good)->not->toBeNull()
        ->and($good->units_per_package)->toBe(6);
});

it('saves the delivery information when provided', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);

    $data = barcodeSaveData(OrderStatusesEnum::NEW->value, $warehouse->id, $good->id, $cashbox->id);
    $data['delivery_information'] = "Имя: Иван\nТелефон: 998901112233";

    Livewire::test(OrderBarcodeApp::class)->call('save', $data);

    expect(Order::query()->latest('id')->first()->delivery_information)
        ->toBe("Имя: Иван\nТелефон: 998901112233");
});

it('stores large payments and change including the change amount in UZS', function (): void {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);

    $data = barcodeSaveData(OrderStatusesEnum::NEW->value, $warehouse->id, $good->id, $cashbox->id);
    $data['changes'] = [[
        'date' => now()->format('Y-m-d'),
        'amount' => 100_000_000.25,
        'currency_id' => Currency::UZS_ID,
        'cashbox_id' => $cashbox->id,
    ]];
    $data['payments'] = [array_merge($data['changes'][0], ['amount' => 100_002_000.25])];

    Livewire::test(OrderBarcodeApp::class)->call('save', $data);

    $order = Order::query()->latest('id')->firstOrFail();
    $change = $order->changes()->firstOrFail();

    expect((float) $order->payments()->firstOrFail()->amount)->toBe(100_002_000.25)
        ->and((float) $change->amount)->toBe(100_000_000.25)
        ->and((float) $change->amount_uzs)->toBe(100_000_000.25);
});

it('stores null delivery information when blank or absent', function () {
    $warehouse = Warehouse::factory()->create();
    $cashbox = Cashbox::create(['name' => 'Главная касса']);
    $good = Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);

    $data = barcodeSaveData(OrderStatusesEnum::NEW->value, $warehouse->id, $good->id, $cashbox->id);
    $data['delivery_information'] = '';

    Livewire::test(OrderBarcodeApp::class)->call('save', $data);

    expect(Order::query()->latest('id')->first()->delivery_information)->toBeNull();
});
