<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Filament\Resources\CashboxCategories\CashboxCategoryResource;
use Modules\Cash\Filament\Resources\CashboxCategories\Pages\ManageCashboxCategories;
use Modules\Cash\Filament\Resources\CashboxesResource\Pages\ManageCashboxes;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\CashboxCategory;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Filament::setCurrentPanel('cash');
    $user = User::factory()->create();
    foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete'] as $action) {
        $user->givePermissionTo(Permission::findOrCreate($action.':CashboxCategory', 'web'));
    }
    $this->actingAs($user);
});

it('registers the category resource without adding a navigation item', function () {
    expect(Filament::getCurrentPanel()->getResources())->toContain(CashboxCategoryResource::class)
        ->and(CashboxCategoryResource::shouldRegisterNavigation())->toBeFalse();

    $this->get(CashboxCategoryResource::getUrl())->assertSuccessful();
});

it('creates and renames a category', function () {
    Livewire::test(ManageCashboxCategories::class)
        ->callAction('create', data: ['name' => 'Retail'])
        ->assertHasNoActionErrors();

    $category = CashboxCategory::query()->sole();

    Livewire::test(ManageCashboxCategories::class)
        ->callAction(TestAction::make('edit')->table($category), data: ['name' => 'Retail'])
        ->assertHasNoActionErrors()
        ->callAction(TestAction::make('edit')->table($category), data: ['name' => 'Wholesale'])
        ->assertHasNoActionErrors();

    expect($category->fresh()->name)->toBe('Wholesale');
});

it('validates category names', function (string $name, string $rule) {
    CashboxCategory::factory()->create(['name' => 'Retail']);

    Livewire::test(ManageCashboxCategories::class)
        ->callAction('create', data: ['name' => $name])
        ->assertHasActionErrors(['name' => $rule]);

    expect(CashboxCategory::query()->count())->toBe(1);
})->with([
    'required' => ['', 'required'],
    'unique' => ['Retail', 'unique'],
    'maximum length' => [str_repeat('a', 256), 'max'],
]);

it('rejects renaming a category to an existing name', function () {
    CashboxCategory::factory()->create(['name' => 'Retail']);
    $category = CashboxCategory::factory()->create(['name' => 'Wholesale']);

    Livewire::test(ManageCashboxCategories::class)
        ->callAction(TestAction::make('edit')->table($category), data: ['name' => 'Retail'])
        ->assertHasActionErrors(['name' => 'unique']);

    expect($category->fresh()->name)->toBe('Wholesale');
});

it('deletes unused categories and disables deletion for categories with cashboxes', function () {
    $empty = CashboxCategory::factory()->create();
    $used = CashboxCategory::factory()->create();
    Cashbox::factory()->create(['category_id' => $used->id]);

    Livewire::test(ManageCashboxCategories::class)
        ->assertTableColumnStateSet('cashboxes_count', 1, record: $used)
        ->assertActionDisabled(TestAction::make('delete')->table($used))
        ->callAction(TestAction::make('delete')->table($empty))
        ->assertHasNoActionErrors();

    expect($empty->fresh())->toBeNull()
        ->and($used->fresh())->not->toBeNull();
});

it('denies access without category permissions', function () {
    $this->actingAs(User::factory()->create());

    $this->get(CashboxCategoryResource::getUrl())->assertForbidden();
});

it('requires separate permissions for category mutations', function () {
    $user = User::factory()->create();
    $user->givePermissionTo('ViewAny:CashboxCategory');
    $this->actingAs($user);
    $category = CashboxCategory::factory()->create();

    Livewire::test(ManageCashboxCategories::class)
        ->assertActionHidden('create')
        ->assertActionHidden(TestAction::make('edit')->table($category))
        ->assertActionHidden(TestAction::make('delete')->table($category));
});

it('opens category management in a modal from the cashboxes page', function () {
    auth()->user()->givePermissionTo(Permission::findOrCreate('ViewAny:Cashbox', 'web'));
    Livewire::test(ManageCashboxes::class)
        ->assertActionVisible('categories')
        ->assertActionExists('categories', fn ($action): bool => $action->getLabel() === 'Категории'
            && $action->getModalHeading() === 'Категории касс'
            && $action->getUrl() === null
            && ! $action->hasFormWrapper())
        ->mountAction('categories')
        ->assertActionMounted('categories')
        ->assertSeeLivewire(ManageCashboxCategories::class);
});

it('creates edits and deletes categories inside the embedded modal', function () {
    $component = Livewire::test(ManageCashboxCategories::class, ['inModal' => true])
        ->assertViewIs('cash::filament.resources.cashbox-categories.modal')
        ->mountAction('create')
        ->assertActionMounted('create')
        ->fillForm(['name' => 'Retail'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    $category = CashboxCategory::query()->sole();
    $component
        ->assertCanSeeTableRecords([$category])
        ->mountAction(TestAction::make('edit')->table($category))
        ->assertActionMounted(TestAction::make('edit')->table($category))
        ->assertSchemaStateSet(['name' => 'Retail'])
        ->fillForm(['name' => 'Wholesale'])
        ->callMountedAction()
        ->assertHasNoActionErrors();

    expect($category->fresh()->name)->toBe('Wholesale');

    $component
        ->callAction(TestAction::make('delete')->table($category))
        ->assertHasNoActionErrors()
        ->assertCanNotSeeTableRecords([$category]);

    expect($category->fresh())->toBeNull();
});

it('hides category management from cashbox users without category access', function () {
    $user = User::factory()->create();
    $user->givePermissionTo(Permission::findOrCreate('ViewAny:Cashbox', 'web'));
    $this->actingAs($user);

    Livewire::test(ManageCashboxes::class)
        ->assertActionHidden('categories');

    Livewire::test(ManageCashboxCategories::class, ['inModal' => true])->assertForbidden();
});
