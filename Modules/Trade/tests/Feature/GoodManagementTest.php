<?php

use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\TextInputColumn;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Validator;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Trade\Database\Seeders\GoodCategorySeeder;
use Modules\Trade\Filament\Resources\GoodCategories\GoodCategoryResource;
use Modules\Trade\Filament\Resources\GoodCategories\Pages\ManageGoodCategories;
use Modules\Trade\Filament\Resources\GoodResource\Pages\ListGoods;
use Modules\Trade\Models\Good;
use Modules\Trade\Models\GoodCategory;
use Modules\Trade\Rules\UniqueGoodCategoryName;
use Spatie\Permission\Models\Permission;

function goodManagementCurrency(): void
{
    if (Currency::find(Currency::UZS_ID)) {
        return;
    }

    $currency = new Currency([
        'name' => 'UZS',
        'code' => 'UZS',
    ]);
    $currency->id = Currency::UZS_ID;
    $currency->save();
}

/**
 * @param  array<int, string>  $permissions
 */
function goodManagementUser(array $permissions): User
{
    $user = User::factory()->create();

    foreach ($permissions as $permissionName) {
        $user->givePermissionTo(Permission::findOrCreate($permissionName, 'web'));
    }

    return $user;
}

beforeEach(function () {
    goodManagementCurrency();
    Filament::setCurrentPanel('trade');
});

it('shows the category count in the navigation menu badge', function () {
    expect(GoodCategoryResource::getNavigationBadge())->toBe('0')
        ->and(GoodCategoryResource::getNavigationBadgeColor())->toBe('gray');

    GoodCategory::factory()->count(2)->create();

    expect(GoodCategoryResource::getNavigationBadge())->toBe('2')
        ->and(GoodCategoryResource::getNavigationBadgeColor())->toBe('success');
});

it('stores a description and associates a good with a category', function () {
    $category = GoodCategory::factory()->create([
        'name' => '  Hisoblagichlar  ',
    ]);

    $good = Good::create([
        'name' => 'Elektr hisoblagich',
        'description' => 'Uch fazali elektr hisoblagich.',
        'category_id' => $category->id,
        'status' => true,
    ]);

    expect($category->name)->toBe('Hisoblagichlar')
        ->and($category->sort_order)->toBe(1000)
        ->and($good->description)->toBe('Uch fazali elektr hisoblagich.')
        ->and($good->category->is($category))->toBeTrue()
        ->and($category->goods()->sole()->is($good))->toBeTrue();
});

it('validates category names without case or surrounding whitespace', function () {
    $category = GoodCategory::factory()->create([
        'name' => 'Hisoblagichlar',
    ]);

    $duplicateValidator = Validator::make(
        ['name' => '  HISOBLAGICHLAR  '],
        ['name' => [new UniqueGoodCategoryName]],
    );
    $unchangedValidator = Validator::make(
        ['name' => 'hisoblagichlar'],
        ['name' => [new UniqueGoodCategoryName($category->id)]],
    );

    expect($duplicateValidator->fails())->toBeTrue()
        ->and($duplicateValidator->errors()->first('name'))->toBe('Категория с таким названием уже существует.')
        ->and($unchangedValidator->passes())->toBeTrue();
});

it('enforces case insensitive category uniqueness in the database', function () {
    GoodCategory::factory()->create([
        'name' => 'Hisoblagichlar',
    ]);

    expect(fn () => GoodCategory::factory()->create([
        'name' => 'HISOBLAGICHLAR',
    ]))->toThrow(QueryException::class);
});

it('prevents deleting a category that has goods', function () {
    $category = GoodCategory::factory()->create();

    Good::create([
        'name' => 'Elektr hisoblagich',
        'category_id' => $category->id,
        'status' => true,
    ]);

    expect(fn () => $category->delete())->toThrow(QueryException::class);
});

it('seeds the development good categories idempotently', function () {
    $this->seed(GoodCategorySeeder::class);
    $this->seed(GoodCategorySeeder::class);

    expect(GoodCategory::query()->orderBy('sort_order')->pluck('name')->all())->toBe([
        'Счетчики',
        'Концентраторы',
        'Оптические порты',
    ]);
});

it('shows and edits category ordering in the category table', function () {
    $laterCategory = GoodCategory::factory()->create([
        'name' => 'Transformatorlar',
        'sort_order' => 20,
    ]);
    $firstCategory = GoodCategory::factory()->create([
        'name' => 'Hisoblagichlar',
        'sort_order' => 10,
    ]);
    $alphabeticalCategory = GoodCategory::factory()->create([
        'name' => 'Avtomatlar',
        'sort_order' => 10,
    ]);

    Good::create([
        'name' => 'Elektr hisoblagich',
        'category_id' => $firstCategory->id,
        'status' => true,
    ]);

    $this->actingAs(goodManagementUser([
        'ViewAny:GoodCategory',
        'Update:GoodCategory',
        'Delete:GoodCategory',
    ]));

    Livewire::test(ManageGoodCategories::class)
        ->assertCanSeeTableRecords([$alphabeticalCategory, $firstCategory, $laterCategory], inOrder: true)
        ->assertTableColumnExists('id')
        ->assertTableColumnExists('goods_count')
        ->assertTableColumnStateSet('goods_count', 1, record: $firstCategory)
        ->assertTableColumnExists(
            'sort_order',
            fn ($column): bool => $column instanceof TextInputColumn,
        )
        ->assertActionDisabled(TestAction::make('delete')->table($firstCategory))
        ->assertActionEnabled(TestAction::make('delete')->table($laterCategory))
        ->call('updateTableColumnState', 'sort_order', (string) $laterCategory->id, 5);

    expect($laterCategory->refresh()->sort_order)->toBe(5);
});

it('shows category and description controls in goods management', function () {
    $category = GoodCategory::factory()->create([
        'name' => 'Hisoblagichlar',
    ]);
    $description = 'Uch fazali elektr energiyasini hisobga olish uchun mo‘ljallangan hisoblagich.';
    $good = Good::create([
        'name' => 'Elektr hisoblagich',
        'description' => $description,
        'category_id' => $category->id,
        'status' => true,
    ]);

    $this->actingAs(goodManagementUser(['ViewAny:Good']));

    Livewire::test(ListGoods::class)
        ->assertCanSeeTableRecords([$good])
        ->assertFormFieldExists(
            'category_id',
            checkFieldUsing: fn ($field): bool => $field instanceof Select
                && $field->isSearchable()
                && $field->hasCreateOptionActionFormSchema(),
        )
        ->assertFormFieldExists('description')
        ->assertTableColumnStateSet('category.name', 'Hisoblagichlar', record: $good)
        ->assertTableColumnStateSet('description', $description, record: $good)
        ->assertTableColumnExists(
            'description',
            fn ($column): bool => $column instanceof TextColumn
                && $column->getCharacterLimit() === 50
                && $column->isSearchable(),
        )
        ->assertTableColumnExists(
            'sort_order',
            fn ($column): bool => $column instanceof TextInputColumn,
        )
        ->assertTableFilterExists('category_id');
});
