<?php

use App\Models\User;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\EditExpense;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\ListExpenses;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;

beforeEach(function () {
    Filament::setCurrentPanel('cash');
    Gate::before(fn (): bool => true);
    $this->actingAs(User::factory()->create());
    $this->withoutVite();
    $this->currency = Currency::query()->forceCreate(['id' => Currency::UZS_ID, 'name' => 'UZS', 'code' => 'UZS']);
    $this->expenseCategory = ExpenseCategory::factory()->create();
    $this->archivedCashbox = Cashbox::factory()->create(['name' => 'Archived cashbox', 'status' => 'archive']);
    $this->activeCashbox = Cashbox::factory()->create(['name' => 'Active cashbox', 'status' => 'active']);
    $this->otherActiveCashbox = Cashbox::factory()->create(['name' => 'Another cashbox', 'status' => 'active']);
});

it('only offers active cashboxes in expense forms', function (string $form) {
    $component = match ($form) {
        'create' => Livewire::test(CreateExpense::class),
        'create modal' => Livewire::test(ListExpenses::class)->mountAction('create'),
        'difference' => Livewire::test(ListExpenses::class)->mountAction('addDifferenceExpense'),
        'edit' => Livewire::test(EditExpense::class, ['record' => Expense::withoutEvents(fn () => Expense::factory()->create([
            'cashbox_id' => $this->activeCashbox->id,
            'currency_id' => $this->currency->id,
            'category_id' => $this->expenseCategory->id,
        ]))->getRouteKey()]),
    };

    $component
        ->assertSchemaComponentExists('cashbox_id', checkComponentUsing: fn (Select $field): bool => array_keys($field->getOptions()) === [$this->activeCashbox->id, $this->otherActiveCashbox->id])
        ->assertSchemaStateSet(['cashbox_id' => $this->activeCashbox->id]);
})->with(['create', 'create modal', 'edit', 'difference']);

it('leaves the expense cashbox selector empty when there are no active cashboxes', function (string $form) {
    Cashbox::query()->update(['status' => 'archive']);

    $component = match ($form) {
        'create' => Livewire::test(CreateExpense::class),
        'create modal' => Livewire::test(ListExpenses::class)->mountAction('create'),
        'difference' => Livewire::test(ListExpenses::class)->mountAction('addDifferenceExpense'),
    };

    $component
        ->assertSchemaComponentExists('cashbox_id', checkComponentUsing: fn (Select $field): bool => $field->getOptions() === [])
        ->assertSchemaStateSet(['cashbox_id' => null]);
})->with(['create', 'create modal', 'difference']);

it('rejects an archived cashbox submitted to an expense form', function (string $form) {
    $data = [
        'amount' => 100,
        'fact_amount' => 0,
        'currency_id' => $this->currency->id,
        'cashbox_id' => $this->archivedCashbox->id,
        'category_id' => $this->expenseCategory->id,
        'date' => '2026-10-07',
    ];

    if ($form === 'create') {
        Livewire::test(CreateExpense::class)
            ->fillForm($data)
            ->call('create')
            ->assertHasFormErrors(['cashbox_id' => 'in']);
    } else {
        Livewire::test(ListExpenses::class)
            ->callAction($form === 'create modal' ? 'create' : 'addDifferenceExpense', data: $data)
            ->assertHasActionErrors(['cashbox_id' => 'in']);
    }

    expect(Expense::query()->count())->toBe(0);
})->with(['create', 'create modal', 'difference']);
