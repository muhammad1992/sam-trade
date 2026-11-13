<?php

use App\Models\User;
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

it('shows quantities in a separate column and expands both columns together', function (int $count) {
    for ($index = 1; $index <= $count; $index++) {
        $good = GoodFactory::new()->create(['name' => "Товар {$index}"]);
        $this->order->items()->create([
            'item_id' => $good->id,
            'amount' => $index + 2,
            'price' => 2000,
            'warehouse_id' => $this->warehouse->id,
        ]);
    }

    $component = Livewire::test(ListOrders::class)
        ->assertCanSeeTableRecords([$this->order])
        ->assertTableColumnExists('product_quantities');

    $renderColumn = function (string $name) use ($component): string {
        return $component->instance()->getTable()->getColumn($name)
            ->record($this->order->fresh())->toHtml();
    };

    $products = $renderColumn('products');
    $quantities = $renderColumn('product_quantities');

    foreach (['products', 'product_quantities'] as $name) {
        expect($component->instance()->getTable()->getColumn($name)->getWidth())->toBe('1%');
    }

    expect($products)->not->toContain('шт')
        ->and($quantities)->not->toContain('Товар')
        ->and($component->instance()->getTable()->getColumn('product_quantities')->getLabel())->toBe('Количество');

    if ($count === 0) {
        expect($products)->toContain('—')
            ->and($quantities)->toContain('—');

        return;
    }

    expect($products)->toContain('Товар 1')->not->toContain('Товар 2', 'Товар 3')
        ->and($quantities)->toContain('3 шт')->not->toContain('4 шт', '5 шт');

    foreach ([$products, $quantities] as $html) {
        expect($html)->toContain('flex-col', 'gap-1', 'leading-6', 'whitespace-nowrap');
    }

    if ($count === 1) {
        expect($products)->not->toContain('...');

        return;
    }

    expect($products)->toContain('...');

    $component->call('callTableColumnAction', 'products', (string) $this->order->getKey())
        ->assertSet('expandedProductOrders.'.$this->order->getKey(), true)
        ->assertSet('mountedActions', []);

    expect($renderColumn('products'))->toContain('Товар 1', 'Товар 2', 'Товар 3')
        ->not->toContain('...', 'шт')
        ->and($renderColumn('product_quantities'))->toContain('3 шт', '4 шт', '5 шт')
        ->not->toContain('Товар');

    $component->call('callTableColumnAction', 'products', (string) $this->order->getKey())
        ->assertSet('expandedProductOrders', []);

    expect($renderColumn('products'))->toContain('Товар 1', '...')->not->toContain('Товар 2', 'Товар 3')
        ->and($renderColumn('product_quantities'))->toContain('3 шт')->not->toContain('4 шт', '5 шт');
})->with([0, 1, 3]);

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
