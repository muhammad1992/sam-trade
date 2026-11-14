<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ViewOrder;
use Modules\Trade\Livewire\OrderViewApp;
use Modules\Trade\Models\Order;
use Spatie\Permission\Models\Permission;

function orderViewerUser(): User
{
    $user = User::factory()->create();
    $user->givePermissionTo([
        Permission::findOrCreate('ViewAny:Order', 'web'),
        Permission::findOrCreate('View:Order', 'web'),
        Permission::findOrCreate('Update:Order', 'web'),
    ]);

    return $user;
}

beforeEach(function () {
    if (! Currency::find(Currency::UZS_ID)) {
        $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
        $currency->id = Currency::UZS_ID;
        $currency->save();
    }
    Filament::setCurrentPanel('trade');
});

it('opens the vue (barcode) editor from the edit button on the view page', function () {
    $warehouse = Warehouse::factory()->create();

    $order = Order::create([
        'date' => now()->format('Y-m-d'),
        'warehouse_id' => $warehouse->id,
        'currency_id' => Currency::UZS_ID,
        'status' => OrderStatusesEnum::NEW,
    ]);

    $this->actingAs(orderViewerUser());

    Livewire::test(ViewOrder::class, ['record' => $order->getRouteKey()])->assertSeeLivewire(OrderViewApp::class);

    expect(Livewire::test(OrderViewApp::class, ['orderId' => $order->id])->instance()->mingleData()['urls']['edit'])
        ->toBe(OrderResource::getUrl('barcode-edit', ['record' => $order]));
});
