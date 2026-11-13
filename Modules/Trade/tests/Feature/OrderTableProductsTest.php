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

it('renders products in an expandable cell with aligned quantities', function (int $count) {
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
        ->assertCanSeeTableRecords([$this->order]);

    $column = $component->instance()->getTable()->getColumn('products')->record($this->order->fresh());
    $html = $column->toHtml();
    $document = new DOMDocument;
    $document->loadHTML('<?xml encoding="UTF-8">'.$html);
    $xpath = new DOMXPath($document);
    $buttons = $xpath->query('//button');

    expect($column->getAction())->toBeNull()
        ->and($column->isClickDisabled())->toBeTrue();

    if ($count === 0) {
        expect($html)->toContain('—')
            ->and($buttons->length)->toBe(0);

        return;
    }

    expect($buttons->length)->toBe(1);
    $button = $buttons->item(0);
    expect($button->getAttribute('class'))->toContain('grid-cols-[minmax(0,1fr)_auto]');

    $cells = $xpath->query('./span', $button);
    expect($cells->length)->toBe($count * 2);

    for ($index = 0; $index < $count; $index++) {
        $name = $cells->item($index * 2);
        $quantity = $cells->item($index * 2 + 1);

        expect($name->textContent)->toContain('Товар '.($index + 1))
            ->and(trim($quantity->textContent))->toBe(($index + 3).' шт')
            ->and($quantity->getAttribute('class'))->toContain('text-right', 'whitespace-nowrap', 'tabular-nums');

        foreach ([$name, $quantity] as $cell) {
            expect($cell->hasAttribute('x-cloak'))->toBe($index > 0)
                ->and($cell->getAttribute('x-show'))->toBe($index > 0 ? 'expanded' : '');
        }
    }

    expect($button->hasAttribute('disabled'))->toBe($count === 1);

    if ($count > 1) {
        expect($button->getAttribute('x-on:click.prevent.stop'))->toBe('expanded = ! expanded')
            ->and($button->getAttribute('x-bind:aria-expanded'))->toBe('expanded')
            ->and($xpath->query('./span/span[@x-show="! expanded"]', $button)->item(0)->textContent)->toBe('...');
    } else {
        expect($html)->not->toContain('...', 'x-on:click');
    }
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
