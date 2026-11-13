<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use Modules\Trade\Models\Customer;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();

    foreach (['ViewAny', 'View', 'Create', 'Update'] as $action) {
        $user->givePermissionTo(Permission::findOrCreate($action.':Customer', 'web'));
    }

    $this->actingAs($user);
});

it('creates a customer with multiple INNs stored as a JSON array of strings', function () {
    $inn = ['001234567', '987654321'];

    Livewire::test(ListCustomers::class)
        ->callAction('create', data: ['name' => 'Multiple INNs', 'status' => true, 'inn' => $inn])
        ->assertHasNoActionErrors();

    $customer = Customer::query()->sole();

    expect($customer->inn)->toBe($inn)
        ->and(json_decode($customer->getRawOriginal('inn'), true, flags: JSON_THROW_ON_ERROR))->toBe($inn);
});

it('allows creating a customer without an INN', function () {
    Livewire::test(ListCustomers::class)
        ->callAction('create', data: ['name' => 'Without INN', 'status' => true])
        ->assertHasNoActionErrors();

    expect(Customer::query()->sole()->inn)->toBe([]);
});

it('loads edits and clears customer INNs', function () {
    $customer = Customer::query()->create(['name' => 'Existing customer', 'inn' => ['001234567', '987654321']]);
    $action = TestAction::make('edit')->table($customer);

    Livewire::test(ListCustomers::class)
        ->mountAction($action)
        ->assertSchemaStateSet(['inn' => ['001234567', '987654321']])
        ->fillForm(['inn' => ['001234567', '123456789']])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($customer->fresh()->inn)->toBe(['001234567', '123456789']);

    Livewire::test(ListCustomers::class)
        ->callAction($action, data: ['inn' => []])
        ->assertHasNoActionErrors();

    expect($customer->fresh()->inn)->toBe([]);
});

it('supports an existing customer without INNs', function () {
    $customer = Customer::query()->create(['name' => 'Legacy customer']);

    expect($customer->fresh()->inn)->toBeNull();

    Livewire::test(ListCustomers::class)
        ->callAction(TestAction::make('edit')->table($customer), data: ['inn' => ['001234567']])
        ->assertHasNoActionErrors();

    expect($customer->fresh()->inn)->toBe(['001234567']);
});

it('shows all customer INNs in the table and detail view', function () {
    $customer = Customer::query()->create(['name' => 'Visible INNs', 'inn' => ['001234567', '987654321']]);

    Livewire::test(ListCustomers::class)
        ->assertTableColumnStateSet('inn', $customer->inn, record: $customer)
        ->assertSee('001234567')
        ->assertSee('987654321');

    Livewire::test(ViewCustomer::class, ['record' => $customer->getRouteKey()])
        ->assertSchemaComponentStateSet('inn', $customer->inn, 'infolist')
        ->assertSee('001234567')
        ->assertSee('987654321');
});
