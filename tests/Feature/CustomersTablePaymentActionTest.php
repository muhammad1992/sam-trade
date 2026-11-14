<?php

use App\Models\User;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Livewire\CustomersApp;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\OrderPayment;
use Spatie\Permission\Models\Permission;

function customerRowPaymentData(Customer $customer, array $overrides = []): array
{
    return [
        'customer_id' => $customer->id,
        'order_id' => null,
        'date' => today()->toDateString(),
        'amount' => 125000,
        'currency_id' => Currency::UZS_ID,
        'cashbox_id' => test()->cashbox->id,
        'exchange_rate' => null,
        'note' => 'Row payment',
        ...$overrides,
    ];
}

beforeEach(function () {
    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create();
    $this->user->givePermissionTo([
        Permission::findOrCreate('ViewAny:Customer', 'web'),
        Permission::findOrCreate('View:Customer', 'web'),
    ]);
    $this->actingAs($this->user);

    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    $this->customer = Customer::query()->create(['name' => 'Alpha', 'status' => true]);
    $this->otherCustomer = Customer::query()->create(['name' => 'Beta', 'status' => true]);
    $this->cashbox = Cashbox::factory()->create(['name' => 'Main']);
});

it('adds a payment for the customer of the clicked row', function () {
    Livewire::test(CustomersApp::class)
        ->call('savePayment', customerRowPaymentData($this->otherCustomer))
        ->assertReturned(fn (array $result): bool => $result['success'] && str_ends_with($result['message'], 'создан'));

    $payment = OrderPayment::query()->sole();

    expect($payment->customer_id)->toBe($this->otherCustomer->id)
        ->and($payment->order_id)->toBeNull()
        ->and($payment->cashbox_id)->toBe($this->cashbox->id)
        ->and((float) $payment->amount)->toBe(125000.0)
        ->and($payment->currency_id)->toBe(Currency::UZS_ID)
        ->and($payment->date->toDateString())->toBe(today()->toDateString())
        ->and($payment->note)->toBe('Row payment');
});

it('requires a cashbox when adding a payment from the row', function () {
    Livewire::test(CustomersApp::class)
        ->call('savePayment', customerRowPaymentData($this->customer, ['cashbox_id' => null]))
        ->assertReturned(fn (array $result): bool => ! $result['success']
            && $result['message'] === 'Выберите кассу.'
            && array_key_exists('cashbox_id', $result['errors']));

    expect(OrderPayment::query()->count())->toBe(0);
});

it('hides the row payment action from users who cannot view the customer', function () {
    $listOnlyUser = User::factory()->create();
    $listOnlyUser->givePermissionTo(Permission::findOrCreate('ViewAny:Customer', 'web'));
    $this->actingAs($listOnlyUser);

    $rows = collect(Livewire::test(CustomersApp::class)->call('loadRows')->effects['returns'][0]);

    expect($rows->pluck('can_pay')->unique()->all())->toBe([false]);

    Livewire::test(CustomersApp::class)
        ->call('customerOrders', $this->customer->id)
        ->assertForbidden();

    Livewire::test(CustomersApp::class)
        ->call('savePayment', customerRowPaymentData($this->customer))
        ->assertForbidden();

    expect(OrderPayment::query()->count())->toBe(0);
});

it('shows the row payment action to users who can view the customer', function () {
    $rows = collect(Livewire::test(CustomersApp::class)->call('loadRows')->effects['returns'][0]);

    expect($rows->pluck('can_pay')->unique()->all())->toBe([true]);

    Livewire::test(CustomersApp::class)
        ->call('customerOrders', $this->customer->id)
        ->assertReturned([]);
});

it('does not change existing payments from the customers page', function () {
    $payment = OrderPayment::query()->create(customerRowPaymentData($this->customer, ['amount' => 300]));

    Livewire::test(CustomersApp::class)
        ->call('savePayment', customerRowPaymentData($this->customer, ['id' => $payment->id, 'amount' => 1]))
        ->assertForbidden();

    expect((float) $payment->fresh()->amount)->toBe(300.0);
});
