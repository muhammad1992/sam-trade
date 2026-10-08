<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Features\SupportLockedProperties\CannotUpdateLockedPropertyException;
use Livewire\Livewire;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\OrderResource;
use Modules\Trade\Livewire\CustomerSoldDevicesTable;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\OrderItemDevice;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerSoldDevicesHelpers.php';

beforeEach(function () {
    soldDevicesCurrency();
    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create();
    $this->user->givePermissionTo([
        Permission::findOrCreate('ViewAny:Customer', 'web'),
        Permission::findOrCreate('View:Customer', 'web'),
    ]);
    $this->actingAs($this->user);
    $this->customer = Customer::query()->create(['name' => 'Клиент A', 'status' => true]);
    $this->otherCustomer = Customer::query()->create(['name' => 'Клиент B', 'status' => true]);
    $this->good = soldDevicesGood(1, 'Счётчик Alpha');
    $this->concentrator = soldDevicesGood(2, 'Концентратор Beta');
    $this->firstDevice = Device::factory()->create([
        'model_id' => 1, 'factory_number' => '021260000001', 'status' => DeviceStatusEnum::InStock,
    ]);
    $this->secondDevice = Device::factory()->create([
        'model_id' => 2, 'factory_number' => '029260000002', 'status' => DeviceStatusEnum::Sold,
    ]);
    $this->firstOrder = soldDevicesOrder($this->customer, date: '2026-10-01');
    $this->secondOrder = soldDevicesOrder($this->customer, date: '2026-10-08');
    $this->firstItem = soldDevicesItem($this->firstOrder, $this->good, 5, [$this->firstDevice]);
    $this->secondItem = soldDevicesItem($this->secondOrder, $this->concentrator, 3, [$this->secondDevice]);
    $this->rows = OrderItemDevice::query()->orderBy('id')->get();
});

it('renders historical rows and an unfiltered summary with the current status and sale link', function () {
    $this->firstDevice->updateQuietly(['model_id' => 2]);
    $table = Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->assertOk()
        ->assertCanSeeTableRecords($this->rows->reverse(), inOrder: true)
        ->assertTableColumnStateSet('orderItem.item.name', 'Счётчик Alpha', $this->rows->first())
        ->assertSee('Всего продано: 8')
        ->assertSee('с заводским номером: 2')
        ->assertSee('без номера: 6')
        ->assertSee('На складе')
        ->assertSee('Продано')
        ->assertSee('01.10.2026')
        ->assertSee('08.10.2026')
        ->assertSee(OrderResource::getUrl('view', ['record' => $this->firstOrder->id]), escape: false);

    expect($table->instance()->getTable()->getQueryStringIdentifier())->toBe('customerSoldDevices')
        ->and($table->instance()->getTableRecords()->total())->toBe(2);
});

it('orders equal sale dates by descending sale and row identifiers and can sort dates', function () {
    $thirdOrder = soldDevicesOrder($this->customer, date: '2026-10-08');
    soldDevicesItem($thirdOrder, $this->good, 2, [$this->firstDevice, $this->secondDevice]);
    $newRows = OrderItemDevice::query()->whereNotIn('id', $this->rows->modelKeys())->orderByDesc('id')->get();

    Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->assertCanSeeTableRecords($newRows->concat($this->rows->reverse()), inOrder: true)
        ->sortTable('orderItem.order.date', 'asc')
        ->assertCanSeeTableRecords(collect([$this->rows->first()])->concat($newRows)->push($this->rows->last()), inOrder: true);
});

it('searches partial factory numbers and case insensitive historical product names', function (string $search, ?int $rowIndex) {
    $table = Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->searchTable($search)
        ->assertSee('Всего продано: 8')
        ->assertSee('с заводским номером: 2')
        ->assertSee('без номера: 6');

    $expected = $rowIndex === null ? collect() : collect([$this->rows[$rowIndex]]);
    $table->assertCanSeeTableRecords($expected)
        ->assertCanNotSeeTableRecords($this->rows->diff($expected));
})->with([
    'factory fragment' => ['000001', 0],
    'Latin case insensitive' => ['ALPHA', 0],
    'Cyrillic case insensitive' => ['КОНЦЕНТРАТОР', 1],
    'no match' => ['missing-device', null],
]);

it('filters by a product offered only when numbered rows exist for this customer', function () {
    $otherGood = soldDevicesGood(11, 'Другой счётчик');
    soldDevicesItem(soldDevicesOrder($this->customer), $otherGood, 4);
    soldDevicesItem(soldDevicesOrder($this->otherCustomer), $otherGood, 1, [$this->firstDevice]);

    Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->assertTableFilterExists('item_id', fn ($filter): bool => $filter->getOptions() === [
            2 => 'Концентратор Beta', 1 => 'Счётчик Alpha',
        ])
        ->filterTable('item_id', 1)
        ->assertCanSeeTableRecords($this->rows->take(1))
        ->assertCanNotSeeTableRecords($this->rows->skip(1));
});

it('uses inclusive optional sale date boundaries and combines them with the product filter', function (array $range, array $indexes, ?int $itemId) {
    $table = Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->filterTable('sale_date', $range);
    if ($itemId !== null) {
        $table->filterTable('item_id', $itemId);
    }
    $expected = collect($this->rows->all())->only($indexes);
    $table->assertCanSeeTableRecords($expected)
        ->assertCanNotSeeTableRecords($this->rows->diff($expected));
})->with([
    'from only inclusive' => [['from' => '2026-10-08', 'until' => null], [1], null],
    'until only inclusive' => [['from' => null, 'until' => '2026-10-01'], [0], null],
    'both boundaries inclusive' => [['from' => '2026-10-01', 'until' => '2026-10-08'], [0, 1], null],
    'same day inclusive' => [['from' => '2026-10-01', 'until' => '2026-10-01'], [0], null],
    'dates and product' => [['from' => '2026-10-01', 'until' => '2026-10-08'], [1], 2],
]);

it('finds distinct exact factory numbers and displays missing numbers in input order', function () {
    $otherDevice = Device::factory()->create(['model_id' => 1, 'factory_number' => '021260000099']);
    soldDevicesItem(soldDevicesOrder($this->otherCustomer), $this->good, 1, [$otherDevice]);

    $table = Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->filterTable('factory_numbers', ['numbers' => "missing-first,021260000001;021260000099\n029260000002\t021260000001;000001"])
        ->assertCanSeeTableRecords($this->rows)
        ->assertSee('Найдено 2 из 5')
        ->assertSee('Не найдено:')
        ->assertSee('missing-first, 021260000099, 000001');

    $table->filterTable('item_id', 1)
        ->assertSee('Найдено 1 из 5')
        ->assertSee('missing-first, 021260000099, 029260000002, 000001')
        ->assertSee('Всего продано: 8');
    $table->searchTable('no-match')->assertSee('Найдено 0 из 5');
    $table->searchTable('')->removeTableFilter('item_id')
        ->filterTable('sale_date', ['from' => '2026-10-08', 'until' => null])
        ->assertSee('Найдено 1 из 5');
});

it('counts matched factory numbers across every page without counting repeated sales twice', function () {
    $devices = Device::factory()->count(12)->create(['model_id' => 1]);
    $order = soldDevicesOrder($this->customer);
    soldDevicesItem($order, $this->good, 12, $devices->all());
    soldDevicesItem(soldDevicesOrder($this->customer), $this->good, 1, [$devices->first()]);
    $numbers = $devices->pluck('factory_number')->implode("\n");

    $table = Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->set('tableRecordsPerPage', 10)
        ->filterTable('factory_numbers', ['numbers' => $numbers])
        ->assertSee('Найдено 12 из 12')
        ->assertDontSee('Не найдено:');

    expect($table->instance()->getTableRecords()->total())->toBe(13);
    $table->call('gotoPage', 2, 'customerSoldDevicesPage')
        ->assertSee('Найдено 12 из 12');
});

it('hides the factory number results when input is empty or filters are cleared', function () {
    Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->filterTable('factory_numbers', ['numbers' => " \n,; "])
        ->assertCanSeeTableRecords($this->rows)
        ->assertDontSee('Найдено')
        ->filterTable('factory_numbers', ['numbers' => 'missing'])
        ->assertSee('Найдено 0 из 1')
        ->resetTableFilters()
        ->assertDontSee('Найдено')
        ->assertCanSeeTableRecords($this->rows);
});

it('shows the other customer marker below the current device status', function () {
    $otherOrder = soldDevicesOrder($this->otherCustomer, OrderStatusesEnum::PROCESSING);
    soldDevicesItem($otherOrder, $this->good, 1, [$this->firstDevice]);
    $this->firstDevice->forceFill(['status' => DeviceStatusEnum::Reserved, 'active_order_id' => $otherOrder->id])->saveQuietly();

    Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])
        ->assertSee('Зарезервирован')
        ->assertSee('Есть продажа другому клиенту: Клиент B');
});

it('requires the existing customer view permission', function () {
    $this->actingAs(User::factory()->create());
    Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id])->assertForbidden();
});

it('locks the customer identifier against client updates', function () {
    $table = Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id]);
    expect(fn () => $table->set('customerId', $this->otherCustomer->id))
        ->toThrow(CannotUpdateLockedPropertyException::class);
});

it('rechecks the customer view permission on subsequent requests', function () {
    $table = Livewire::test(CustomerSoldDevicesTable::class, ['customerId' => $this->customer->id]);
    $this->user->revokePermissionTo('View:Customer');

    $table->searchTable('Alpha')->assertForbidden();
});
