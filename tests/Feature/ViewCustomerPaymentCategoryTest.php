<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Livewire\Livewire;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ViewCustomer;
use Modules\Trade\Models\Customer;
use Modules\Trade\Models\OrderPayment;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Filament::setCurrentPanel('trade');
    $user = User::factory()->create();
    $user->givePermissionTo([
        Permission::findOrCreate('ViewAny:Customer', 'web'),
        Permission::findOrCreate('View:Customer', 'web'),
    ]);
    $this->actingAs($user);

    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    $this->customer = Customer::query()->create(['name' => 'Test customer', 'status' => true]);
    $this->category = CashboxCategory::factory()->create(['name' => 'Retail']);
    $this->otherCategory = CashboxCategory::factory()->create(['name' => 'Bank']);
    $this->emptyCategory = CashboxCategory::factory()->create(['name' => 'Empty']);
    $this->cashboxes = collect([
        Cashbox::factory()->create(['name' => 'Main', 'category_id' => $this->category->id]),
        Cashbox::factory()->create(['name' => 'Branch', 'category_id' => $this->category->id]),
        Cashbox::factory()->create(['name' => 'Bank', 'category_id' => $this->otherCategory->id]),
        Cashbox::factory()->create(['name' => 'Other', 'category_id' => null]),
    ]);
});

it('shows an optional cashbox category and all cashboxes by default', function () {
    Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->mountAction('add_payment')
        ->assertSchemaStateSet(['cashbox_category_id' => null])
        ->assertFormFieldExists('cashbox_category_id', fn (Select $field): bool => ! $field->isRequired()
            && ! $field->isDehydrated()
            && $field->getOptions() === CashboxCategory::query()->orderBy('name')->pluck('name', 'id')->all())
        ->assertFormFieldExists('cashbox_id', fn (Select $field): bool => count($field->getOptions()) === 4);
});

it('filters payment cashbox options by the selected category', function (string $category, array $expectedIndexes) {
    $expectedIds = array_map(fn (int $index): int => $this->cashboxes[$index]->id, $expectedIndexes);

    Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->mountAction('add_payment')
        ->fillForm(['cashbox_category_id' => $this->{$category}->id])
        ->assertFormFieldExists('cashbox_id', fn (Select $field): bool => array_keys($field->getOptions()) === $expectedIds);
})->with([
    'multiple cashboxes' => ['category', [0, 1]],
    'another category' => ['otherCategory', [2]],
    'empty category' => ['emptyCategory', []],
]);

it('clears an incompatible cashbox when the category changes', function (int $cashboxIndex) {
    Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->mountAction('add_payment')
        ->fillForm(['cashbox_id' => $this->cashboxes[$cashboxIndex]->id, 'amount' => 125000])
        ->set('mountedActions.0.data.cashbox_category_id', $this->otherCategory->id)
        ->assertSchemaStateSet(['cashbox_id' => null, 'amount' => 125000]);
})->with([
    'different category' => [0],
    'uncategorized cashbox' => [3],
]);

it('keeps a matching cashbox and restores all options when the category is cleared', function () {
    $cashboxId = $this->cashboxes[0]->id;

    Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->mountAction('add_payment')
        ->fillForm(['cashbox_id' => $cashboxId])
        ->set('mountedActions.0.data.cashbox_category_id', $this->category->id)
        ->assertSchemaStateSet(['cashbox_id' => $cashboxId])
        ->set('mountedActions.0.data.cashbox_category_id', null)
        ->assertSchemaStateSet(['cashbox_id' => $cashboxId])
        ->assertFormFieldExists('cashbox_id', fn (Select $field): bool => count($field->getOptions()) === 4);
});

it('saves a customer payment with or without a category filter', function (bool $filterCategory, int $cashboxIndex) {
    $cashboxId = $this->cashboxes[$cashboxIndex]->id;
    $date = today()->toDateString();

    Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->callAction('add_payment', data: [
            'cashbox_category_id' => $filterCategory ? $this->category->id : null,
            'cashbox_id' => $cashboxId,
            'amount' => 125000,
            'currency_id' => Currency::UZS_ID,
            'payment_date' => $date,
            'note' => 'Customer payment',
        ])
        ->assertHasNoActionErrors();

    $payment = $this->customer->payments()->sole();

    expect($payment->cashbox_id)->toBe($cashboxId)
        ->and($payment->order_id)->toBeNull()
        ->and((float) $payment->amount)->toBe(125000.0)
        ->and($payment->currency_id)->toBe(Currency::UZS_ID)
        ->and($payment->date->toDateString())->toBe($date)
        ->and($payment->note)->toBe('Customer payment');
})->with([
    'selected category' => [true, 0],
    'no category with an uncategorized cashbox' => [false, 3],
]);

it('rejects missing or incompatible cashboxes when saving a filtered payment', function (?int $cashboxIndex, string $rule) {
    Livewire::test(ViewCustomer::class, ['record' => $this->customer->getRouteKey()])
        ->callAction('add_payment', data: [
            'cashbox_category_id' => $this->category->id,
            'cashbox_id' => $cashboxIndex === null ? null : $this->cashboxes[$cashboxIndex]->id,
            'amount' => 125000,
            'currency_id' => Currency::UZS_ID,
            'payment_date' => today()->toDateString(),
        ])
        ->assertHasActionErrors(['cashbox_id' => $rule]);

    expect(OrderPayment::query()->count())->toBe(0);
})->with([
    'missing cashbox' => [null, 'required'],
    'cashbox from another category' => [2, 'in'],
]);
