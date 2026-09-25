<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Actions\SyncExpenseAttachments;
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
