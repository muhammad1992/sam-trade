<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Livewire;
use Modules\Cash\Filament\Resources\CashboxesResource\Pages\ManageCashboxes;
use Modules\Cash\Models\Cashbox;

beforeEach(function () {
    Filament::setCurrentPanel('cash');
    Gate::before(fn (): bool => true);
    $this->actingAs(User::factory()->create());
});

it('marks existing cashboxes active and can roll back the status column', function () {
    $migration = require base_path('Modules/Cash/database/migrations/2026_10_07_192711_add_status_to_cashboxes_table.php');
    $migration->down();

    expect(Schema::hasColumn('cashboxes', 'status'))->toBeFalse();

    $cashbox = Cashbox::factory()->create();
    $migration->up();

    expect($cashbox->fresh()->status)->toBe('active');
});

it('defaults new cashboxes to active', function () {
    expect(Cashbox::factory()->create()->fresh()->status)->toBe('active');

    Livewire::test(ManageCashboxes::class)
        ->mountAction('create')
        ->assertSchemaStateSet(['status' => 'active'])
        ->fillForm(['name' => 'Main cashbox'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(Cashbox::query()->where('name', 'Main cashbox')->sole()->status)->toBe('active');
});

it('creates archives and reactivates cashboxes', function () {
    Livewire::test(ManageCashboxes::class)
        ->callAction('create', data: ['name' => 'Archived cashbox', 'status' => 'archive'])
        ->assertHasNoActionErrors();

    $cashbox = Cashbox::query()->sole();
    expect($cashbox->status)->toBe('archive');

    Livewire::test(ManageCashboxes::class)
        ->mountAction(TestAction::make('edit')->table($cashbox))
        ->assertSchemaStateSet(['status' => 'archive'])
        ->fillForm(['status' => 'active'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($cashbox->fresh()->status)->toBe('active');

    Livewire::test(ManageCashboxes::class)
        ->callAction(TestAction::make('edit')->table($cashbox), data: ['status' => 'archive'])
        ->assertHasNoActionErrors();

    expect($cashbox->fresh()->status)->toBe('archive');
});

it('rejects invalid cashbox statuses', function (?string $status, string $rule) {
    Livewire::test(ManageCashboxes::class)
        ->callAction('create', data: ['name' => 'Invalid cashbox', 'status' => $status])
        ->assertHasActionErrors(['status' => $rule]);

    expect(Cashbox::query()->count())->toBe(0);
})->with([
    'required' => [null, 'required'],
    'unknown' => ['inactive', 'in'],
]);

it('displays Russian status labels and filters cashboxes by status', function () {
    $active = Cashbox::factory()->create(['status' => 'active']);
    $archived = Cashbox::factory()->create(['status' => 'archive']);

    Livewire::test(ManageCashboxes::class)
        ->assertCanSeeTableRecords([$active, $archived])
        ->assertSee('Статус')
        ->assertTableColumnFormattedStateSet('status', 'Активная', record: $active)
        ->assertTableColumnFormattedStateSet('status', 'Архивная', record: $archived)
        ->filterTable('status', 'active')
        ->assertCanSeeTableRecords([$active])
        ->assertCanNotSeeTableRecords([$archived])
        ->filterTable('status', 'archive')
        ->assertCanSeeTableRecords([$archived])
        ->assertCanNotSeeTableRecords([$active]);
});
