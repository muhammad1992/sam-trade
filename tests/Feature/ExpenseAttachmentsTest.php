<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Actions\SyncExpenseAttachments;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\EditExpense;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\ListExpenses;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Spatie\Permission\Models\Permission;

beforeEach(function () {
    Filament::setCurrentPanel('cash');
    $this->user = User::factory()->create();
    foreach (['ViewAny', 'View', 'Create', 'Update', 'Delete', 'ForceDelete'] as $action) {
        $this->user->givePermissionTo(Permission::findOrCreate($action.':Expense', 'web'));
    }
    $this->actingAs($this->user);
    $this->withoutVite();

    config(['cash.expense_attachments_disk' => 'expense_attachments']);
    Storage::fake('expense_attachments');
    Storage::disk('expense_attachments')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration): string => "https://s3.test/{$path}?expires={$expiration->getTimestamp()}"
    );

    $this->currency = Currency::query()->create(['name' => 'UZS', 'code' => 'UZS']);
    $this->cashbox = Cashbox::factory()->create();
    $this->expenseCategory = ExpenseCategory::factory()->create();
});

function makeAttachableExpense(array $attributes = []): Expense
{
    return Expense::factory()->create($attributes + [
        'date' => '2026-09-10',
        'amount' => 1000,
        'currency_id' => test()->currency->id,
        'cashbox_id' => test()->cashbox->id,
        'category_id' => test()->expenseCategory->id,
    ]);
}

function fakePdf(string $name): UploadedFile
{
    return UploadedFile::fake()->createWithContent($name, "%PDF-1.4\n1 0 obj << /Type /Catalog >> endobj\ntrailer << /Root 1 0 R >>\n%%EOF\n");
}

function expenseAttachmentPaths(Expense $expense): array
{
    return $expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION)
        ->map(fn (Media $media): string => $media->getPathRelativeToRoot())
        ->all();
}

it('stores new attachments on the configured disk with their original names', function () {
    $expense = makeAttachableExpense();

    SyncExpenseAttachments::run($expense, [
        UploadedFile::fake()->image('chek.jpg'),
        fakePdf('nakladnaya.pdf'),
    ]);

    $attachments = $expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION);

    expect($attachments)->toHaveCount(2)
        ->and($attachments->pluck('file_name')->all())->toEqualCanonicalizing(['chek.jpg', 'nakladnaya.pdf'])
        ->and($attachments->pluck('disk')->unique()->all())->toBe(['expense_attachments']);

    foreach (expenseAttachmentPaths($expense) as $path) {
        Storage::disk('expense_attachments')->assertExists($path);
    }
});

it('removes only attachments that belong to the given expense', function () {
    $expense = makeAttachableExpense();
    $otherExpense = makeAttachableExpense();
    SyncExpenseAttachments::run($expense, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);
    SyncExpenseAttachments::run($otherExpense, [UploadedFile::fake()->image('c.jpg')]);

    $removed = $expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION)->firstWhere('file_name', 'a.jpg');
    $removedPath = $removed->getPathRelativeToRoot();
    $foreign = $otherExpense->fresh()->getFirstMedia(Expense::ATTACHMENTS_COLLECTION);

    SyncExpenseAttachments::run($expense->fresh(), [UploadedFile::fake()->image('d.jpg')], [$removed->id, $foreign->id]);

    expect($expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION)->pluck('file_name')->all())->toEqualCanonicalizing(['b.jpg', 'd.jpg'])
        ->and(Media::query()->whereKey($foreign->id)->exists())->toBeTrue();
    Storage::disk('expense_attachments')->assertMissing($removedPath);
});

it('rejects exceeding the attachment limit without changing anything', function () {
    $expense = makeAttachableExpense();
    SyncExpenseAttachments::run($expense, array_map(
        fn (int $index): UploadedFile => UploadedFile::fake()->image("existing-{$index}.jpg"),
        range(1, 4),
    ));
    $removable = $expense->fresh()->getFirstMedia(Expense::ATTACHMENTS_COLLECTION);

    expect(fn () => SyncExpenseAttachments::run(
        $expense->fresh(),
        [UploadedFile::fake()->image('new-1.jpg'), UploadedFile::fake()->image('new-2.jpg'), UploadedFile::fake()->image('new-3.jpg')],
        [$removable->id],
    ))->toThrow(ValidationException::class);

    expect($expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION))->toHaveCount(4)
        ->and(Media::query()->whereKey($removable->id)->exists())->toBeTrue();

    SyncExpenseAttachments::run($expense->fresh(), [UploadedFile::fake()->image('new-1.jpg'), UploadedFile::fake()->image('new-2.jpg')], [$removable->id]);

    expect($expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION))->toHaveCount(5);
});

it('keeps attachments on soft delete and removes them on force delete', function () {
    $expense = makeAttachableExpense();
    SyncExpenseAttachments::run($expense, [UploadedFile::fake()->image('chek.jpg')]);
    $path = expenseAttachmentPaths($expense)[0];

    $expense->fresh()->delete();

    Storage::disk('expense_attachments')->assertExists($path);
    expect(Media::query()->count())->toBe(1);

    Expense::withTrashed()->find($expense->id)->forceDelete();

    Storage::disk('expense_attachments')->assertMissing($path);
    expect(Media::query()->count())->toBe(0);
});

it('does not recalculate cashbox balances when only attachments change', function () {
    $expense = makeAttachableExpense();
    CalculateCashboxBalanceFromDate::shouldNotRun();

    SyncExpenseAttachments::run($expense, [UploadedFile::fake()->image('chek.jpg')]);
    SyncExpenseAttachments::run($expense->fresh(), [], [$expense->fresh()->getFirstMedia(Expense::ATTACHMENTS_COLLECTION)->id]);

    expect($expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION))->toBeEmpty();
});

it('attaches files when creating an expense in the admin panel', function () {
    Livewire::test(CreateExpense::class)
        ->fillForm([
            'amount' => 1500,
            'currency_id' => $this->currency->id,
            'date' => '2026-09-10',
            'category_id' => $this->expenseCategory->id,
            'cashbox_id' => $this->cashbox->id,
            'attachments' => [UploadedFile::fake()->image('chek.jpg')],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $attachment = Expense::query()->sole()->getFirstMedia(Expense::ATTACHMENTS_COLLECTION);

    expect($attachment)->not->toBeNull()
        ->and($attachment->file_name)->toBe('chek.jpg')
        ->and($attachment->disk)->toBe('expense_attachments');
    Storage::disk('expense_attachments')->assertExists($attachment->getPathRelativeToRoot());
});

it('deletes files removed from the admin edit form', function () {
    $expense = makeAttachableExpense();
    SyncExpenseAttachments::run($expense, [UploadedFile::fake()->image('keep.jpg'), UploadedFile::fake()->image('drop.jpg')]);
    $attachments = $expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION);
    $keep = $attachments->firstWhere('file_name', 'keep.jpg');
    $drop = $attachments->firstWhere('file_name', 'drop.jpg');
    $dropPath = $drop->getPathRelativeToRoot();

    Livewire::test(EditExpense::class, ['record' => $expense->getRouteKey()])
        ->assertFormSet(['attachments' => [$keep->uuid, $drop->uuid]])
        ->set('data.attachments', [$keep->uuid => $keep->uuid])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION)->pluck('id')->all())->toBe([$keep->id]);
    Storage::disk('expense_attachments')->assertMissing($dropPath);
});

it('shows the attachment count in the admin table', function () {
    $withFiles = makeAttachableExpense();
    SyncExpenseAttachments::run($withFiles, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);
    $withoutFiles = makeAttachableExpense();

    Livewire::test(ListExpenses::class)
        ->assertTableColumnStateSet('media_count', 2, $withFiles)
        ->assertTableColumnStateSet('media_count', 0, $withoutFiles);
});
