<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use League\Flysystem\UnableToWriteFile;
use Livewire\Livewire;
use Modules\Cash\Actions\CalculateCashboxBalanceFromDate;
use Modules\Cash\Actions\SyncExpenseAttachments;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\CreateExpense;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\EditExpense;
use Modules\Cash\Livewire\CashApp;
use Modules\Cash\Livewire\ExpensesApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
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

it('accepts real Excel workbooks', function (string $writerType, string $extension) {
    $spreadsheet = new Spreadsheet;
    $spreadsheet->getActiveSheet()->setCellValue('A1', 'Накладная');
    $path = tempnam(sys_get_temp_dir(), 'expense-xl').'.'.$extension;
    IOFactory::createWriter($spreadsheet, $writerType)->save($path);
    $expense = makeAttachableExpense();

    SyncExpenseAttachments::run($expense, [new UploadedFile($path, "nakladnaya.{$extension}", null, null, true)]);

    expect($expense->fresh()->getFirstMedia(Expense::ATTACHMENTS_COLLECTION)->file_name)->toBe("nakladnaya.{$extension}");
})->with([
    'xlsx' => ['Xlsx', 'xlsx'],
    'legacy xls' => ['Xls', 'xls'],
]);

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

it('shows the attachment count in the admin expenses page', function () {
    $withFiles = makeAttachableExpense();
    SyncExpenseAttachments::run($withFiles, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);
    $withoutFiles = makeAttachableExpense();

    $counts = collect(app(ExpensesApp::class)->loadRows('2026-09-01', '2026-09-30'))->pluck('attachments_count', 'id');

    expect($counts->sortKeys()->all())->toBe([$withFiles->id => 2, $withoutFiles->id => 0]);
});

function cashAppExpensePayload(array $overrides = []): array
{
    return $overrides + [
        'amount' => 2500,
        'currency_id' => test()->currency->id,
        'category_id' => test()->expenseCategory->id,
        'cashbox_id' => test()->cashbox->id,
        'date' => '2026-09-10',
        'note' => 'Канцтовары',
    ];
}

it('stores files uploaded from the cash page together with a new expense', function () {
    Livewire::test(CashApp::class)
        ->set('attachments', [UploadedFile::fake()->image('chek.jpg'), fakePdf('nakladnaya.pdf')])
        ->call('addExpense', cashAppExpensePayload())
        ->assertReturned('success')
        ->assertSet('attachments', []);

    $expense = Expense::query()->sole();

    expect($expense->note)->toBe('Канцтовары')
        ->and($expense->getMedia(Expense::ATTACHMENTS_COLLECTION)->pluck('file_name')->all())->toEqualCanonicalizing(['chek.jpg', 'nakladnaya.pdf']);
});

it('creates an expense from the cash page without files', function () {
    Livewire::test(CashApp::class)
        ->call('addExpense', cashAppExpensePayload())
        ->assertReturned('success');

    expect(Expense::query()->sole()->getMedia(Expense::ATTACHMENTS_COLLECTION))->toBeEmpty();
});

it('rejects invalid attachments from the cash page without creating anything', function (Closure $files) {
    Livewire::test(CashApp::class)
        ->set('attachments', $files())
        ->call('addExpense', cashAppExpensePayload())
        ->assertReturned(fn ($result): bool => is_array($result) && filled(array_filter(
            array_keys($result['errors'] ?? []),
            fn (string $key): bool => str_starts_with($key, 'attachments'),
        )))
        ->assertSet('attachments', []);

    expect(Expense::query()->count())->toBe(0)
        ->and(Media::query()->count())->toBe(0);
})->with([
    'more than five files' => fn (): array => array_map(
        fn (int $index): UploadedFile => UploadedFile::fake()->image("chek-{$index}.jpg"),
        range(1, 6),
    ),
    'html file' => fn (): array => [UploadedFile::fake()->create('page.html', 10, 'text/html')],
    'svg image' => fn (): array => [UploadedFile::fake()->create('logo.svg', 10, 'image/svg+xml')],
    'executable' => fn (): array => [UploadedFile::fake()->create('setup.exe', 10, 'application/x-msdownload')],
    'larger than 10 MB' => fn (): array => [UploadedFile::fake()->create('scan.pdf', 11 * 1024, 'application/pdf')],
]);

it('adds and removes files when an expense is edited on the cash page', function () {
    $expense = makeAttachableExpense();
    $otherExpense = makeAttachableExpense();
    SyncExpenseAttachments::run($expense, [UploadedFile::fake()->image('old-1.jpg'), UploadedFile::fake()->image('old-2.jpg')]);
    SyncExpenseAttachments::run($otherExpense, [UploadedFile::fake()->image('foreign.jpg')]);
    $removed = $expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION)->firstWhere('file_name', 'old-1.jpg');
    $foreign = $otherExpense->fresh()->getFirstMedia(Expense::ATTACHMENTS_COLLECTION);

    Livewire::test(CashApp::class)
        ->set('attachments', [fakePdf('new.pdf')])
        ->call('updateExpense', cashAppExpensePayload([
            'id' => (string) $expense->id,
            'amount' => 3000,
            'removed_attachment_ids' => [$removed->id, $foreign->id],
        ]))
        ->assertReturned('success')
        ->assertSet('attachments', []);

    expect((float) $expense->fresh()->amount)->toBe(3000.0)
        ->and($expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION)->pluck('file_name')->all())->toEqualCanonicalizing(['old-2.jpg', 'new.pdf'])
        ->and(Media::query()->whereKey($foreign->id)->exists())->toBeTrue();
});

it('rejects an edit that would exceed the attachment limit without changing the expense', function () {
    $expense = makeAttachableExpense(['amount' => 1000]);
    SyncExpenseAttachments::run($expense, array_map(
        fn (int $index): UploadedFile => UploadedFile::fake()->image("existing-{$index}.jpg"),
        range(1, 4),
    ));

    Livewire::test(CashApp::class)
        ->set('attachments', [UploadedFile::fake()->image('new-1.jpg'), UploadedFile::fake()->image('new-2.jpg')])
        ->call('updateExpense', cashAppExpensePayload(['id' => $expense->id, 'amount' => 5000]))
        ->assertReturned(fn ($result): bool => isset($result['errors']['attachments']));

    expect((float) $expense->fresh()->amount)->toBe(1000.0)
        ->and($expense->fresh()->getMedia(Expense::ATTACHMENTS_COLLECTION))->toHaveCount(4);
});

it('reports a storage failure instead of creating an expense without its files', function () {
    $failingDisk = Mockery::mock(FilesystemAdapter::class)->shouldIgnoreMissing();
    $failingDisk->shouldReceive('put')->andThrow(UnableToWriteFile::atLocation('chek.jpg', 'RustFS is unavailable'));
    Storage::set('expense_attachments', $failingDisk);
    $this->withoutExceptionHandling();

    Livewire::test(CashApp::class)
        ->set('attachments', [UploadedFile::fake()->image('chek.jpg')])
        ->call('addExpense', cashAppExpensePayload())
        ->assertReturned(['errors' => ['attachments' => ['Не удалось сохранить файлы. Попробуйте ещё раз.']]])
        ->assertSet('attachments', []);

    expect(Expense::query()->count())->toBe(0)
        ->and(Media::query()->count())->toBe(0);
});

it('returns temporary links for the attachments of an expense', function () {
    $expense = makeAttachableExpense();
    SyncExpenseAttachments::run($expense, [fakePdf('nakladnaya.pdf')]);
    $media = $expense->fresh()->getFirstMedia(Expense::ATTACHMENTS_COLLECTION);

    Livewire::test(CashApp::class)
        ->call('getExpenseAttachments', $expense->id)
        ->assertReturned(fn (array $attachments): bool => count($attachments) === 1
            && $attachments[0]['id'] === $media->id
            && $attachments[0]['name'] === 'nakladnaya.pdf'
            && $attachments[0]['mime_type'] === 'application/pdf'
            && str_starts_with($attachments[0]['url'], 'https://s3.test/'.$media->getPathRelativeToRoot().'?expires='));
});

it('forbids reading attachment links without the view permission', function () {
    $expense = makeAttachableExpense();
    SyncExpenseAttachments::run($expense, [fakePdf('nakladnaya.pdf')]);

    $this->actingAs(User::factory()->create());

    Livewire::test(CashApp::class)
        ->call('getExpenseAttachments', $expense->id)
        ->assertForbidden();
});

it('includes the attachment count in the cash page expense rows', function () {
    $withFiles = makeAttachableExpense();
    SyncExpenseAttachments::run($withFiles, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);
    $withoutFiles = makeAttachableExpense();

    $app = app(CashApp::class);
    $app->cashbox_id = -1;
    $app->setFilters(2026, 9, '2026-09-01', '2026-09-30');

    $rows = $app->loadExpenses()['expenses']->where('source', 'expenses')->keyBy(fn ($row): int => (int) $row->id);

    expect($rows[$withFiles->id]->attachments_count)->toBe(2)
        ->and($rows[$withoutFiles->id]->attachments_count)->toBe(0)
        ->and($app->mingleData()['attachment_rules'])->toBe([
            'max_files' => Expense::MAX_ATTACHMENTS,
            'max_size_kb' => Expense::MAX_ATTACHMENT_SIZE_KB,
            'mime_types' => Expense::ATTACHMENT_MIME_TYPES,
        ]);
});
