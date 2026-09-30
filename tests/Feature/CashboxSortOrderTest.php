<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Cash\Filament\Resources\CashboxesResource\Pages\ManageCashboxes;
use Modules\Cash\Models\Cashbox;

beforeEach(function () {
    Filament::setCurrentPanel('cash');
    Gate::before(fn (): bool => true);
    $this->actingAs(User::factory()->create());
});

it('defaults the cashbox sort order', function () {
    expect(Cashbox::factory()->create()->fresh()->sort_order)->toBe(1000);

    Livewire::test(ManageCashboxes::class)
        ->mountAction('create')
        ->assertSchemaStateSet(['sort_order' => 1000])
        ->fillForm(['name' => 'Main cashbox'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(Cashbox::query()->where('name', 'Main cashbox')->sole()->sort_order)->toBe(1000);
});

it('creates and edits a cashbox sort order', function () {
    Livewire::test(ManageCashboxes::class)
        ->callAction('create', data: ['name' => 'Main cashbox', 'sort_order' => 20])
        ->assertHasNoActionErrors();

    $cashbox = Cashbox::query()->sole();
    expect($cashbox->sort_order)->toBe(20);

    Livewire::test(ManageCashboxes::class)
        ->mountAction(TestAction::make('edit')->table($cashbox))
        ->assertSchemaStateSet(['sort_order' => 20])
        ->fillForm(['sort_order' => 0])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($cashbox->fresh()->sort_order)->toBe(0);
});

it('rejects invalid cashbox sort orders', function (mixed $sortOrder, string $rule) {
    Livewire::test(ManageCashboxes::class)
        ->callAction('create', data: ['name' => 'Invalid cashbox', 'sort_order' => $sortOrder])
        ->assertHasActionErrors(['sort_order' => $rule]);

    expect(Cashbox::query()->count())->toBe(0);
})->with([
    'required' => [null, 'required'],
    'negative' => [-1, 'min'],
    'decimal' => [1.5, 'integer'],
    'text' => ['first', 'integer'],
    'out of range' => [2147483648, 'max'],
]);

it('displays and sorts cashboxes by sort order', function () {
    $later = Cashbox::factory()->create(['sort_order' => 20]);
    $earlier = Cashbox::factory()->create(['sort_order' => 10]);

    Livewire::test(ManageCashboxes::class)
        ->assertTableColumnStateSet('sort_order', 20, record: $later)
        ->sortTable('sort_order')
        ->assertCanSeeTableRecords([$earlier, $later], inOrder: true)
        ->sortTable('sort_order', 'desc')
        ->assertCanSeeTableRecords([$later, $earlier], inOrder: true);
});
