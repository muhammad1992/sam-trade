<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Gate;
use Livewire\Livewire;
use Modules\Cash\Filament\Resources\CashboxesResource\Pages\ManageCashboxes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;

beforeEach(function () {
    Filament::setCurrentPanel('cash');
    Gate::before(fn (): bool => true);
    $this->actingAs(User::factory()->create());
});

it('relates categories to cashboxes and allows uncategorized cashboxes', function () {
    $category = CashboxCategory::factory()->create();
    $cashbox = Cashbox::factory()->create(['category_id' => $category->id]);
    $uncategorized = Cashbox::factory()->create();

    expect($cashbox->category->is($category))->toBeTrue()
        ->and($category->cashboxes->sole()->is($cashbox))->toBeTrue()
        ->and($uncategorized->fresh()->category_id)->toBeNull();
});

it('protects categories that have cashboxes from deletion', function () {
    $category = CashboxCategory::factory()->create();
    Cashbox::factory()->create(['category_id' => $category->id]);

    expect(fn () => $category->delete())->toThrow(QueryException::class);
});

it('creates cashboxes with an optional category', function (bool $categorized) {
    $categoryId = $categorized ? CashboxCategory::factory()->create()->id : null;

    Livewire::test(ManageCashboxes::class)
        ->callAction('create', data: ['name' => 'Main cashbox', 'category_id' => $categoryId])
        ->assertHasNoActionErrors();

    expect(Cashbox::query()->sole()->category_id)->toBe($categoryId);
})->with([true, false]);

it('restores changes and clears a cashbox category', function () {
    $category = CashboxCategory::factory()->create();
    $otherCategory = CashboxCategory::factory()->create();
    $cashbox = Cashbox::factory()->create(['category_id' => $category->id]);

    Livewire::test(ManageCashboxes::class)
        ->mountAction(TestAction::make('edit')->table($cashbox))
        ->assertSchemaStateSet(['category_id' => $category->id])
        ->fillForm(['category_id' => $otherCategory->id])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($cashbox->fresh()->category_id)->toBe($otherCategory->id);

    Livewire::test(ManageCashboxes::class)
        ->callAction(TestAction::make('edit')->table($cashbox), data: ['category_id' => null])
        ->assertHasNoActionErrors();

    expect($cashbox->fresh()->category_id)->toBeNull();
});

it('rejects nonexistent categories', function () {
    Livewire::test(ManageCashboxes::class)
        ->callAction('create', data: ['name' => 'Invalid cashbox', 'category_id' => 999999])
        ->assertHasActionErrors(['category_id']);

    expect(Cashbox::query()->count())->toBe(0);
});

it('displays searches sorts and filters cashboxes by category', function () {
    $category = CashboxCategory::factory()->create(['name' => 'Retail']);
    $cashbox = Cashbox::factory()->create(['category_id' => $category->id]);
    $other = Cashbox::factory()->create(['category_id' => CashboxCategory::factory()]);
    $uncategorized = Cashbox::factory()->create();

    Livewire::test(ManageCashboxes::class)
        ->assertCanSeeTableRecords([$cashbox, $other, $uncategorized])
        ->assertTableColumnStateSet('category.name', 'Retail', record: $cashbox)
        ->assertTableColumnStateSet('category.name', null, record: $uncategorized)
        ->filterTable('category_id', $category->id)
        ->assertCanSeeTableRecords([$cashbox])
        ->assertCanNotSeeTableRecords([$other, $uncategorized])
        ->resetTableFilters()
        ->sortTable('category.name')
        ->assertCanSeeTableRecords([$cashbox, $other, $uncategorized])
        ->searchTable('Retail')
        ->assertCanSeeTableRecords([$cashbox])
        ->assertCanNotSeeTableRecords([$other, $uncategorized]);
});

it('creates a category from the cashbox form', function () {
    Livewire::test(ManageCashboxes::class)
        ->mountAction('create')
        ->callAction(TestAction::make('createOption')->schemaComponent('category_id'), data: ['name' => 'Retail'])
        ->assertHasNoActionErrors()
        ->assertSchemaStateSet(['category_id' => CashboxCategory::query()->sole()->id])
        ->fillForm(['name' => 'Retail cashbox'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect(Cashbox::query()->sole()->category_id)->toBe(CashboxCategory::query()->sole()->id);
});

it('validates new category names', function (string $name, string $rule) {
    CashboxCategory::factory()->create(['name' => 'Retail']);

    Livewire::test(ManageCashboxes::class)
        ->mountAction('create')
        ->callAction(TestAction::make('createOption')->schemaComponent('category_id'), data: ['name' => $name])
        ->assertHasActionErrors(['name' => $rule]);

    expect(CashboxCategory::query()->count())->toBe(1);
})->with([
    'required' => ['', 'required'],
    'unique' => ['Retail', 'unique'],
    'maximum length' => [str_repeat('a', 256), 'max'],
]);
