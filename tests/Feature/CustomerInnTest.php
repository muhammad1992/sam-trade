<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use Modules\Trade\Livewire\CustomersApp;
use Modules\Trade\Models\Customer;
use Spatie\Permission\Models\Permission;

function saveCustomerWithInn(array $data): void
{
    Livewire::test(CustomersApp::class)
        ->call('saveCustomer', ['status' => true, 'phone' => null, 'email' => null, 'address' => null, 'note' => null, ...$data])
        ->assertReturned(fn (array $result): bool => $result['success']);
}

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

    saveCustomerWithInn(['name' => 'Multiple INNs', 'inn' => $inn]);

    $customer = Customer::query()->sole();

    expect($customer->inn)->toBe($inn)
        ->and(json_decode($customer->getRawOriginal('inn'), true, flags: JSON_THROW_ON_ERROR))->toBe($inn);
});

it('allows creating a customer without an INN', function () {
    saveCustomerWithInn(['name' => 'Without INN', 'inn' => []]);

    expect(Customer::query()->sole()->inn)->toBe([]);
});

it('edits and clears customer INNs', function () {
    $customer = Customer::query()->create(['name' => 'Existing customer', 'inn' => ['001234567', '987654321']]);

    saveCustomerWithInn(['id' => $customer->id, 'name' => $customer->name, 'inn' => ['001234567', '123456789']]);

    expect($customer->fresh()->inn)->toBe(['001234567', '123456789']);

    saveCustomerWithInn(['id' => $customer->id, 'name' => $customer->name, 'inn' => []]);

    expect($customer->fresh()->inn)->toBe([]);
});

it('supports an existing customer without INNs', function () {
    $customer = Customer::query()->create(['name' => 'Legacy customer']);

    expect($customer->fresh()->inn)->toBeNull();

    saveCustomerWithInn(['id' => $customer->id, 'name' => $customer->name, 'inn' => ['001234567']]);

    expect($customer->fresh()->inn)->toBe(['001234567']);
});

it('shows all customer INNs in the list and detail view', function () {
    $customer = Customer::query()->create(['name' => 'Visible INNs', 'inn' => ['001234567', '987654321']]);
    Customer::query()->create(['name' => 'Legacy customer']);

    $rows = collect(Livewire::test(CustomersApp::class)->call('loadRows')->effects['returns'][0])->keyBy('name');

    expect($rows['Visible INNs']['inn'])->toBe($customer->inn)
        ->and($rows['Legacy customer']['inn'])->toBe([]);

    Livewire::test(ViewCustomer::class, ['record' => $customer->getRouteKey()])
        ->assertSchemaComponentStateSet('inn', $customer->inn, 'infolist')
        ->assertSee('001234567')
        ->assertSee('987654321');
});
