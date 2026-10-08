<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use Modules\Trade\Livewire\CustomerSoldDevicesTable;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\Device;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerSoldDevicesHelpers.php';

beforeEach(function () {
    soldDevicesCurrency();
    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    $user->givePermissionTo([
        Permission::findOrCreate('ViewAny:Customer', 'web'),
        Permission::findOrCreate('View:Customer', 'web'),
    ]);
    $this->actingAs($user);
    $this->customer = Customer::query()->create(['name' => 'Клиент A', 'status' => true]);
    $this->good = soldDevicesGood(1);
});

it('shows the sold device quantity with one aggregate while preserving existing statistics', function () {
    $firstOrder = soldDevicesOrder($this->customer);
    $firstOrder->updateQuietly(['payment_status' => 'paid']);
    soldDevicesItem($firstOrder, $this->good, 7350);
    soldDevicesItem(soldDevicesOrder($this->customer), soldDevicesGood(2, 'Концентратор'), 2);
    soldDevicesItem(soldDevicesOrder($this->customer, OrderStatusesEnum::NEW), $this->good, 40);
    soldDevicesItem(soldDevicesOrder($this->customer, OrderStatusesEnum::PROCESSING), $this->good, 50);
    soldDevicesItem($firstOrder, soldDevicesGood(100, 'Модуль'), 1706);

    $connection = $this->customer->getConnection();
    $connection->enableQueryLog();
    $connection->flushQueryLog();
    $page = Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()]);
    $aggregates = collect($connection->getQueryLog())->filter(fn (array $query): bool => str_contains($query['query'], 'sum("amount")'));
    $connection->disableQueryLog();

    $page
        ->assertOk()
        ->assertSee('Продано устройств')
        ->assertSee('7 352')
        ->assertSchemaComponentStateSet('sold_devices', 7352, 'infolist')
        ->assertSchemaComponentStateSet('orders_total', 4, 'infolist')
        ->assertSchemaComponentStateSet('orders_paid', 1, 'infolist')
        ->assertSchemaComponentStateSet('orders_unpaid', 3, 'infolist');
    expect($aggregates)->toHaveCount(1);
});

it('opens a read only sold devices modal for the current customer with no additional permission', function () {
    $device = Device::factory()->create(['model_id' => 1]);
    soldDevicesItem(soldDevicesOrder($this->customer), $this->good, 8, [$device]);
    $otherCustomer = Customer::query()->create(['name' => 'Клиент B', 'status' => true]);
    $otherDevice = Device::factory()->create(['model_id' => 1]);
    soldDevicesItem(soldDevicesOrder($otherCustomer), $this->good, 17, [$otherDevice]);
    $action = TestAction::make('sold_devices')->schemaComponent('sold_devices', 'infolist');

    $page = Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->assertActionExists($action)
        ->mountAction($action)
        ->assertActionMounted($action)
        ->assertMountedActionModalSee([
            'Проданные устройства', 'Закрыть', 'Всего продано: 8',
            'с заводским номером: 1', 'без номера: 7', $device->factory_number,
        ])
        ->assertMountedActionModalDontSee($otherDevice->factory_number);

    expect($page->instance()->getMountedAction()->getModalSubmitAction())->toBeNull()
        ->and($page->instance()->getMountedAction()->getModalCancelAction()->getLabel())->toBe('Закрыть')
        ->and($page->instance()->getSchema($page->instance()->getMountedActionSchemaName())->getComponents()[0]->getComponent())->toBe(CustomerSoldDevicesTable::class);
});

it('shows zero and opens an empty modal for a customer without sales', function () {
    $action = TestAction::make('sold_devices')->schemaComponent('sold_devices', 'infolist');

    Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->assertSee('Продано устройств')
        ->assertSchemaComponentStateSet('sold_devices', 0, 'infolist')
        ->mountAction($action)
        ->assertActionMounted($action)
        ->assertMountedActionModalSee(['Всего продано: 0', 'с заводским номером: 0', 'без номера: 0']);
});
