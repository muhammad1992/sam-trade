<?php

use App\Export\TableExport;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Actions\SyncExpenseAttachments;
use Modules\Cash\Filament\Resources\ExpenseResource\Pages\ListExpenses;
use Modules\Cash\Livewire\ExpensesApp;
use Modules\Cash\Models\Cashbox;
use Modules\Cash\Models\Currency;
use Modules\Cash\Models\Expense;
use Modules\Cash\Models\ExpenseCategory;
use Modules\Trade\Models\DeviceReturn;
use Modules\Trade\Models\DeviceReturnPayment;
use Spatie\Permission\Models\Permission;

beforeEach(function (): void {
    foreach ([Currency::UZS_ID => 'сум', Currency::USD_ID => '$'] as $id => $name) {
        Currency::query()->forceCreate(['id' => $id, 'name' => $name, 'code' => $id === Currency::UZS_ID ? 'uzs' : 'usd']);
    }

    Filament::setCurrentPanel('trade');
    $this->user = User::factory()->create();
    $this->actingAs($this->user);
    $this->allowAll = true;
    Gate::before(fn (): ?bool => $this->allowAll ? true : null);
    $this->withoutVite();

    config(['cash.expense_attachments_disk' => 'expense_attachments']);
    Storage::fake('expense_attachments');
    Storage::disk('expense_attachments')->buildTemporaryUrlsUsing(
        fn (string $path, DateTimeInterface $expiration): string => "https://s3.test/{$path}"
    );

    $this->office = Cashbox::factory()->create(['name' => 'Офис Накт', 'status' => Cashbox::STATUS_ACTIVE]);
    $this->archived = Cashbox::factory()->create(['name' => 'Старая касса', 'status' => Cashbox::STATUS_ARCHIVE]);
    $this->personal = ExpenseCategory::factory()->create(['name' => 'Личные расходы']);
    $this->officeRent = ExpenseCategory::factory()->create(['name' => 'Подвал офис']);
});

function cashExpense(array $attributes): Expense
{
    return Expense::factory()->create($attributes + [
        'cashbox_id' => test()->office->id,
        'currency_id' => Currency::UZS_ID,
        'category_id' => test()->personal->id,
        'note' => null,
    ]);
}

function cashExpensePermissions(User $user, array $permissions): void
{
    foreach ($permissions as $permission) {
        $user->givePermissionTo(Permission::findOrCreate($permission, 'web'));
    }
}

it('renders the expenses page as a Mingle app under the Касса breadcrumb', function (): void {
    $component = Livewire::test(ListExpenses::class)
        ->assertSuccessful()
        ->assertSeeLivewire(ExpensesApp::class)
        ->assertDontSeeHtml('class="fi-header-heading"');

    expect($component->instance()->getBreadcrumbs())->toBe(['Касса', 'Расход'])
        ->and($component->instance()->getCachedHeaderActions())->toBeEmpty();
});

it('forbids the expenses page and its data without the view permission', function (): void {
    $this->allowAll = false;

    Livewire::test(ListExpenses::class)->assertForbidden();
    Livewire::test(ExpensesApp::class)->assertForbidden();

    cashExpensePermissions($this->user, ['ViewAny:Expense']);
    Livewire::test(ListExpenses::class)->assertSuccessful();
    expect(app(ExpensesApp::class)->mingleData()['can'])->toBe(['create' => false, 'delete_any' => false]);
});

it('offers every cashbox with archived ones marked and the expense categories', function (): void {
    $data = app(ExpensesApp::class)->mingleData();

    expect($data['cashboxes'])->toBe([
        ['id' => $this->office->id, 'name' => 'Офис Накт', 'category_id' => null],
        ['id' => $this->archived->id, 'name' => 'Старая касса (архив)', 'category_id' => null],
    ])
        ->and(array_column($data['categories'], 'name'))->toBe(['Личные расходы', 'Подвал офис'])
        ->and($data['base_currency_id'])->toBe(Currency::UZS_ID)
        ->and($data['usd_currency_id'])->toBe(Currency::USD_ID);
});

it('loads the expenses of the period newest first with their attachments count', function (): void {
    $older = cashExpense(['date' => '2026-11-10', 'amount' => 6144000, 'note' => 'Жаха Личные расходы']);
    $newer = cashExpense(['date' => '2026-11-13', 'amount' => 3100000, 'category_id' => $this->officeRent->id, 'currency_id' => Currency::USD_ID]);
    cashExpense(['date' => '2026-10-31', 'amount' => 1]);
    SyncExpenseAttachments::run($older, [UploadedFile::fake()->image('a.jpg'), UploadedFile::fake()->image('b.jpg')]);

    $rows = app(ExpensesApp::class)->loadRows('2026-11-01', '2026-11-30');

    expect(array_column($rows, 'id'))->toBe([$newer->id, $older->id])
        ->and($rows[1])->toMatchArray([
            'key' => (string) $older->id,
            'number' => 'РК-'.str_pad((string) $older->id, 5, '0', STR_PAD_LEFT),
            'date' => '2026-11-10',
            'category_name' => 'Личные расходы',
            'cashbox_name' => 'Офис Накт',
            'currency' => 'сум',
            'amount' => 6144000.0,
            'note' => 'Жаха Личные расходы',
            'attachments_count' => 2,
            'trashed' => false,
            'can_update' => true,
            'can_delete' => true,
            'can_restore' => false,
        ])
        ->and($rows[0])->toMatchArray(['category_name' => 'Подвал офис', 'currency' => '$', 'attachments_count' => 0]);
});

it('rejects an inverted expense period', function (): void {
    expect(fn () => app(ExpensesApp::class)->loadRows('2026-11-30', '2026-11-01'))->toThrow(ValidationException::class);
});

it('keeps deleted expenses in the recycle bin where they can be restored or removed for good', function (): void {
    $kept = cashExpense(['date' => '2026-11-12', 'amount' => 1000]);
    $restored = cashExpense(['date' => '2026-11-12', 'amount' => 2000]);
    $removed = cashExpense(['date' => '2026-11-12', 'amount' => 3000]);

    Livewire::test(ListExpenses::class)
        ->callAction('deleteSelected', arguments: ['ids' => [$restored->id, $removed->id]])
        ->assertNotified('Удалено расходов: 2')
        ->assertDispatched('list-page-records-changed');

    $app = app(ExpensesApp::class);
    expect(array_column($app->loadRows('2026-11-01', '2026-11-30'), 'id'))->toBe([$kept->id])
        ->and($app->loadRows('2026-11-01', '2026-11-30', true))->each->toMatchArray([
            'trashed' => true,
            'can_update' => false,
            'can_delete' => false,
            'can_restore' => true,
            'can_force_delete' => true,
        ]);

    Livewire::test(ListExpenses::class)
        ->callAction('restore', arguments: ['record' => $restored->id])
        ->assertDispatched('list-page-records-changed');
    Livewire::test(ListExpenses::class)
        ->callAction('forceDelete', arguments: ['record' => $removed->id])
        ->assertDispatched('list-page-records-changed');

    expect(Expense::query()->pluck('id')->sort()->values()->all())->toBe([$kept->id, $restored->id])
        ->and(Expense::withTrashed()->find($removed->id))->toBeNull();
});

it('edits an expense in the Filament modal and reloads the app', function (): void {
    $expense = cashExpense(['date' => '2026-11-12', 'amount' => 1000]);

    Livewire::test(ListExpenses::class)
        ->mountAction('edit', ['record' => $expense->id])
        ->assertSchemaStateSet(['amount' => 1000, 'cashbox_id' => $this->office->id])
        ->fillForm(['amount' => 1500, 'category_id' => $this->officeRent->id])
        ->callMountedAction()
        ->assertHasNoActionErrors()
        ->assertDispatched('list-page-records-changed');

    expect((float) $expense->fresh()->amount)->toBe(1500.0)
        ->and($expense->fresh()->category_id)->toBe($this->officeRent->id);
});

it('creates an expense from the page action', function (): void {
    Livewire::test(ListExpenses::class)
        ->callAction('create', data: [
            'amount' => 50000,
            'currency_id' => Currency::UZS_ID,
            'date' => '2026-11-14',
            'category_id' => $this->personal->id,
            'cashbox_id' => $this->office->id,
            'note' => 'Канцтовары',
        ])
        ->assertHasNoActionErrors()
        ->assertDispatched('list-page-records-changed');

    expect(Expense::query()->sole()->note)->toBe('Канцтовары');
});

it('hides bulk deletion without the delete permission', function (): void {
    $this->allowAll = false;
    cashExpensePermissions($this->user, ['ViewAny:Expense']);

    Livewire::test(ListExpenses::class)->assertActionHidden('deleteSelected');
});

it('ignores page actions for expenses that are missing or in the wrong state', function (string $action, bool $trashed): void {
    $expense = cashExpense(['date' => '2026-11-12', 'amount' => 1000]);
    if ($trashed) {
        $expense->delete();
    }

    Livewire::test(ListExpenses::class)
        ->assertActionHidden($action, ['record' => 999999])
        ->assertActionHidden($action, ['record' => $expense->id]);
})->with([
    'edit a deleted expense' => ['edit', true],
    'delete a deleted expense' => ['delete', true],
    'restore an active expense' => ['restore', false],
    'force delete an active expense' => ['forceDelete', false],
]);

it('exports the requested expenses in the order shown', function (): void {
    Excel::fake();
    $first = cashExpense(['date' => '2026-11-10', 'amount' => 6144000, 'note' => 'Жаха']);
    $second = cashExpense(['date' => '2026-11-13', 'amount' => 10, 'currency_id' => Currency::USD_ID, 'category_id' => null]);

    Livewire::test(ExpensesApp::class)->call('exportExpenses', [$second->id, $first->id, 999999]);

    Excel::assertDownloaded('rasxod-kassa-'.today()->format('Y-m-d').'.xlsx', fn (TableExport $export): bool => $export->array() === [
        [1, 'РК-'.str_pad((string) $second->id, 5, '0', STR_PAD_LEFT), '13.11.2026', null, null, 'Офис Накт', 10.0, '$', 0],
        [2, 'РК-'.str_pad((string) $first->id, 5, '0', STR_PAD_LEFT), '10.11.2026', 'Личные расходы', 'Жаха', 'Офис Накт', 6144000.0, 'сум', 0],
    ]);
});

it('returns temporary attachment links only with the view permission', function (): void {
    $expense = cashExpense(['date' => '2026-11-12', 'amount' => 1000]);
    SyncExpenseAttachments::run($expense, [UploadedFile::fake()->image('check.jpg')]);

    expect(app(ExpensesApp::class)->expenseAttachments($expense->id))->sequence(
        fn ($file) => $file->name->toBe('check.jpg')->url->toStartWith('https://s3.test/'),
    );

    $this->allowAll = false;
    cashExpensePermissions($this->user, ['ViewAny:Expense']);

    Livewire::test(ExpensesApp::class)->call('expenseAttachments', $expense->id)->assertForbidden();
});

function cashDeviceRefund(string $date, float $amount, int $cashboxId, ?string $note = null): DeviceReturnPayment
{
    $deviceReturn = DeviceReturn::query()->create(['date' => $date, 'returner_name' => 'Salim', 'is_resellable' => true]);

    return $deviceReturn->payments()->create([
        'date' => $date,
        'amount' => $amount,
        'currency_id' => Currency::UZS_ID,
        'cashbox_id' => $cashboxId,
        'note' => $note,
    ]);
}

it('lists device return refunds among the expenses with the cashbox they were paid from', function (): void {
    $card = Cashbox::factory()->create(['name' => 'Пластик (Офис) 4786', 'status' => Cashbox::STATUS_ACTIVE]);
    $expense = cashExpense(['date' => '2026-12-20', 'amount' => 120000]);
    $cardRefund = cashDeviceRefund('2026-12-21', 950000, $card->id);
    $officeRefund = cashDeviceRefund('2026-12-21', 1550000, $this->office->id, 'Счётчик не подошёл');
    cashDeviceRefund('2026-11-30', 1, $this->office->id);

    $rows = collect(app(ExpensesApp::class)->loadRows('2026-12-01', '2026-12-31'));

    expect($rows->pluck('key')->all())->toBe([
        'device_return_payments-'.$officeRefund->id,
        'device_return_payments-'.$cardRefund->id,
        (string) $expense->id,
    ])
        ->and($rows->firstWhere('key', 'device_return_payments-'.$cardRefund->id))->toMatchArray([
            'source' => 'device_return_payments',
            'number' => 'ВЗ-'.str_pad((string) $cardRefund->device_return_id, 5, '0', STR_PAD_LEFT),
            'date' => '2026-12-21',
            'category_id' => null,
            'category_name' => 'Возврат покупателю',
            'cashbox_id' => $card->id,
            'cashbox_name' => 'Пластик (Офис) 4786',
            'currency' => 'сум',
            'amount' => 950000.0,
            'note' => 'Возврат от Salim',
            'can_update' => false,
            'can_delete' => false,
        ])
        ->and($rows->firstWhere('key', 'device_return_payments-'.$officeRefund->id))->toMatchArray([
            'cashbox_name' => 'Офис Накт',
            'note' => 'Возврат от Salim · Счётчик не подошёл',
        ])
        ->and($rows->firstWhere('key', 'device_return_payments-'.$cardRefund->id)['url'])->toEndWith('/device-returns/'.$cardRefund->device_return_id);
});

it('drops the refund once its device return is deleted and keeps refunds out of the recycle bin', function (): void {
    $refund = cashDeviceRefund('2026-12-21', 950000, $this->office->id);

    expect(app(ExpensesApp::class)->loadRows('2026-12-01', '2026-12-31', true))->toBe([]);

    $refund->deviceReturn->delete();

    expect(app(ExpensesApp::class)->loadRows('2026-12-01', '2026-12-31'))->toBe([]);
});

it('exports refunds and expenses together by their row keys', function (): void {
    Excel::fake();
    $expense = cashExpense(['date' => '2026-12-20', 'amount' => 120000, 'note' => 'Канцтовары']);
    $refund = cashDeviceRefund('2026-12-21', 950000, $this->office->id);

    Livewire::test(ExpensesApp::class)->call('exportExpenses', ['device_return_payments-'.$refund->id, (string) $expense->id]);

    Excel::assertDownloaded('rasxod-kassa-'.today()->format('Y-m-d').'.xlsx', fn (TableExport $export): bool => $export->array() === [
        [1, 'ВЗ-'.str_pad((string) $refund->device_return_id, 5, '0', STR_PAD_LEFT), '21.12.2026', 'Возврат покупателю', 'Возврат от Salim', 'Офис Накт', 950000.0, 'сум', 0],
        [2, 'РК-'.str_pad((string) $expense->id, 5, '0', STR_PAD_LEFT), '20.12.2026', 'Личные расходы', 'Канцтовары', 'Офис Накт', 120000.0, 'сум', 0],
    ]);
});

it('rejects export keys of unknown sources', function (): void {
    Livewire::test(ExpensesApp::class)
        ->call('exportExpenses', ['order_changes-1'])
        ->assertHasErrors(['keys.0']);
});
