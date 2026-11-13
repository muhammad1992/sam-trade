<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Database\Factories\GoodFactory;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Pages\ListOrders;
use Modules\Trade\Models\Order;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        if (! Currency::find($id)) {
            $currency = new Currency(['name' => $code, 'code' => $code]);
            $currency->id = $id;
            $currency->save();
        }
    }

    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ViewAny:Order', 'web'));
    $this->actingAs($user);

    $this->warehouse = Warehouse::factory()->create();
    $this->order = Order::create([
        'date' => now()->format('Y-m-d'),
        'warehouse_id' => $this->warehouse->id,
        'currency_id' => Currency::UZS_ID,
        'status' => OrderStatusesEnum::NEW,
    ]);
});

it('shows only the first product and adds an ellipsis for additional products', function (int $count) {
    for ($index = 1; $index <= $count; $index++) {
        $good = GoodFactory::new()->create(['name' => "Товар {$index}"]);
        $this->order->items()->create([
            'item_id' => $good->id,
            'amount' => $index + 2,
            'price' => 2000,
            'warehouse_id' => $this->warehouse->id,
        ]);
    }

    $expected = $count === 0 ? '—' : 'Товар 1 - 3 шт'.($count > 1 ? ' ...' : '');
    $component = Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$this->order])
        ->assertTableColumnStateSet('products', $expected, record: $this->order)
        ->assertTableColumnFormattedStateSet('products', $expected, record: $this->order);

    $column = $component->instance()->getTable()->getColumn('products')->record($this->order->fresh());
    $html = $column->toHtml();

    expect($html)->toContain(e($expected))
        ->not->toContain('Товар 2', 'Товар 3');

    if ($count <= 1) {
        $component->assertActionDisabled(TestAction::make('viewProducts')->table($this->order));
    } else {
        $component->assertActionEnabled(TestAction::make('viewProducts')->table($this->order));
    }
})->with([0, 1, 3]);

it('opens a table of all products and their quantities from the products cell', function () {
    foreach (['Первый товар' => 6, 'Второй товар' => 20, 'Третий товар' => 5] as $name => $amount) {
        $good = GoodFactory::new()->create(['name' => $name]);
        $this->order->items()->create([
            'item_id' => $good->id,
            'amount' => $amount,
            'price' => 2000,
            'warehouse_id' => $this->warehouse->id,
        ]);
    }

    $component = Livewire::test(ListOrders::class)
        ->mountAction(TestAction::make('viewProducts')->table($this->order))
        ->assertActionMounted(TestAction::make('viewProducts')->table($this->order));

    $html = $component->instance()->getSchema($component->instance()->getMountedActionSchemaName())->toHtml();

    expect($html)->toContain('<table', 'Товар', 'Количество', 'Первый товар', '6 шт', 'Второй товар', '20 шт', 'Третий товар', '5 шт');
});

it('escapes product names in the compact column', function () {
    $good = GoodFactory::new()->create(['name' => '<b>Счётчик</b>']);
    $this->order->items()->create([
        'item_id' => $good->id,
        'amount' => 2,
        'price' => 2000,
        'warehouse_id' => $this->warehouse->id,
    ]);

    $component = Livewire::test(ListOrders::class);
    $column = $component->instance()->getTable()->getColumn('products')->record($this->order->fresh());

    expect($column->toHtml())->toContain('&lt;b&gt;Счётчик&lt;/b&gt;')
        ->not->toContain('<b>Счётчик</b>');
});
