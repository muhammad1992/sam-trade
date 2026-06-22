<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\Order;
use Spatie\Permission\Models\Permission;

function warehouseColumnCurrencies(): void
{
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        if (! Currency::find($id)) {
            $currency = new Currency(['name' => $code, 'code' => $code]);
            $currency->id = $id;
            $currency->save();
        }
    }
}

function ordersViewerUser(): User
{
    $permission = Permission::findOrCreate('ViewAny:Order', 'web');
    $user = User::factory()->create();
    $user->givePermissionTo($permission);

    return $user;
}

beforeEach(function () {
    warehouseColumnCurrencies();
    Filament::setCurrentPanel('trade');
});

it('shows the distinct warehouses of order items in the orders table', function () {
    $warehouseA = Warehouse::factory()->create(['name' => 'Склад А']);
    $warehouseB = Warehouse::factory()->create(['name' => 'Склад Б']);

    $good = Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);

    $order = Order::create([
        'date' => now()->format('Y-m-d'),
        'warehouse_id' => $warehouseA->id,
        'currency_id' => Currency::UZS_ID,
        'status' => OrderStatusesEnum::NEW,
    ]);

    // Ikki xil skladdan berilgan tovarlar
    $order->items()->create(['item_id' => $good->id, 'amount' => 1, 'price' => 2000, 'warehouse_id' => $warehouseA->id]);
    $order->items()->create(['item_id' => $good->id, 'amount' => 1, 'price' => 2000, 'warehouse_id' => $warehouseB->id]);

    $this->actingAs(ordersViewerUser());

    Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$order])
        ->assertTableColumnStateSet('warehouses', ['Склад А', 'Склад Б'], record: $order);
});

it('shows a single warehouse only once even with multiple items', function () {
    $warehouse = Warehouse::factory()->create(['name' => 'Склад Один']);

    $good = Good::create([
        'name' => 'Счётчик '.uniqid(),
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'status' => true,
    ]);

    $order = Order::create([
        'date' => now()->format('Y-m-d'),
        'warehouse_id' => $warehouse->id,
        'currency_id' => Currency::UZS_ID,
        'status' => OrderStatusesEnum::NEW,
    ]);

    $order->items()->create(['item_id' => $good->id, 'amount' => 1, 'price' => 2000, 'warehouse_id' => $warehouse->id]);
    $order->items()->create(['item_id' => $good->id, 'amount' => 2, 'price' => 2000, 'warehouse_id' => $warehouse->id]);

    $this->actingAs(ordersViewerUser());

    Livewire::test(ListOrders::class)
        ->assertTableColumnStateSet('warehouses', ['Склад Один'], record: $order);
});
