<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\OrderPayment;
use Spatie\Permission\Models\Permission;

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
    $date = today()->toDateString();

    Livewire::test(ListCustomers::class)
        ->callAction(TestAction::make('add_payment')->table($this->otherCustomer), data: [
            'cashbox_id' => $this->cashbox->id,
            'amount' => 125000,
            'currency_id' => Currency::UZS_ID,
            'payment_date' => $date,
            'note' => 'Row payment',
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Сохранено!');

    $payment = OrderPayment::query()->sole();

    expect($payment->customer_id)->toBe($this->otherCustomer->id)
        ->and($payment->order_id)->toBeNull()
        ->and($payment->cashbox_id)->toBe($this->cashbox->id)
        ->and((float) $payment->amount)->toBe(125000.0)
        ->and($payment->currency_id)->toBe(Currency::UZS_ID)
        ->and($payment->date->toDateString())->toBe($date)
        ->and($payment->note)->toBe('Row payment');
});

it('names the customer in the payment modal', function () {
    $component = Livewire::test(ListCustomers::class)
        ->mountAction(TestAction::make('add_payment')->table($this->otherCustomer));

    expect((string) $component->instance()->getMountedAction()->getModalDescription())
        ->toBe('Введите сумму оплаты от клиента «Beta»');
});

it('requires a cashbox when adding a payment from the row', function () {
    Livewire::test(ListCustomers::class)
        ->callAction(TestAction::make('add_payment')->table($this->customer), data: [
            'cashbox_id' => null,
            'amount' => 125000,
            'currency_id' => Currency::UZS_ID,
            'payment_date' => today()->toDateString(),
        ])
        ->assertHasActionErrors(['cashbox_id' => 'required']);

    expect(OrderPayment::query()->count())->toBe(0);
});

it('hides the row payment action from users who cannot view the customer', function () {
    $listOnlyUser = User::factory()->create();
    $listOnlyUser->givePermissionTo(Permission::findOrCreate('ViewAny:Customer', 'web'));
    $this->actingAs($listOnlyUser);

    Livewire::test(ListCustomers::class)
        ->assertActionHidden(TestAction::make('add_payment')->table($this->customer));
});

it('shows the row payment action to users who can view the customer', function () {
    Livewire::test(ListCustomers::class)
        ->assertActionVisible(TestAction::make('add_payment')->table($this->customer));
});
