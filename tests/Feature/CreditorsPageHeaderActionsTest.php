<?php

use App\Models\User;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\CreditorResource\Pages\ListCreditors;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\OrderPayment;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ViewAny:DebtLedger', 'web'));
    $this->actingAs($user);

    foreach ([Currency::UZS_ID => 'UZS', Currency::USD_ID => 'USD'] as $id => $code) {
        $currency = new Currency(['name' => $code, 'code' => $code]);
        $currency->id = $id;
        $currency->save();
    }

    $this->customer = Customer::query()->create(['name' => 'Alpha', 'status' => true]);
    $this->otherCustomer = Customer::query()->create(['name' => 'Beta', 'status' => true]);
    $this->cashbox = Cashbox::factory()->create(['name' => 'Main']);
});

it('shows the payment button and keeps the opening balance inside the actions group', function () {
    $headerActions = collect(Livewire::test(ListCreditors::class)->instance()->getCachedHeaderActions());
    $group = $headerActions->whereInstanceOf(ActionGroup::class)->sole();

    expect($headerActions->whereInstanceOf(Action::class)->map->getName()->values()->all())->toBe(['add_payment'])
        ->and($group->getLabel())->toBe('Действия')
        ->and($group->isButton())->toBeTrue()
        ->and(array_keys($group->getFlatActions()))->toBe(['create_opening_balance']);
});

it('adds a prepayment for the selected customer and lists them as a creditor', function () {
    $date = today()->toDateString();
    $listedCustomerIds = fn ($component): array => $component->instance()->getTableRecords()->pluck('customer_id')->all();

    $component = Livewire::test(ListCreditors::class);
    expect($listedCustomerIds($component))->toBe([]);

    $component
        ->callAction('add_payment', data: [
            'customer_id' => $this->otherCustomer->id,
            'cashbox_id' => $this->cashbox->id,
            'amount' => 125000,
            'currency_id' => Currency::UZS_ID,
            'payment_date' => $date,
            'note' => 'Prepayment',
        ])
        ->assertHasNoActionErrors()
        ->assertNotified('Сохранено!');

    $payment = OrderPayment::query()->sole();

    expect($listedCustomerIds($component))->toBe([$this->otherCustomer->id])
        ->and($payment->customer_id)->toBe($this->otherCustomer->id)
        ->and($payment->order_id)->toBeNull()
        ->and((float) $payment->amount)->toBe(125000.0)
        ->and($payment->date->toDateString())->toBe($date)
        ->and($payment->note)->toBe('Prepayment');
});

it('requires a customer for a payment added from the prepayments page', function () {
    Livewire::test(ListCreditors::class)
        ->callAction('add_payment', data: [
            'customer_id' => null,
            'cashbox_id' => $this->cashbox->id,
            'amount' => 125000,
            'currency_id' => Currency::UZS_ID,
            'payment_date' => today()->toDateString(),
        ])
        ->assertHasActionErrors(['customer_id' => 'required']);

    expect(OrderPayment::query()->count())->toBe(0);
});

it('still opens the opening balance form from the actions group', function () {
    Livewire::test(ListCreditors::class)
        ->mountAction('create_opening_balance')
        ->assertFormFieldExists('customer_id');
});
