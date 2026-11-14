<?php

use App\Export\TableExport;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Cash\Models\Currency;
use Modules\Trade\Filament\Resources\CustomerResource\CustomerResource;
use Modules\Trade\Filament\Resources\CustomerResource\Pages\ListCustomers;
use Modules\Trade\Livewire\CustomersApp;
use Modules\Trade\Models\Customer;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerAccountingHelpers.php';

function customersPageUser(array $abilities): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(array_map(
        fn (string $ability): Permission => Permission::findOrCreate("{$ability}:Customer", 'web'),
        $abilities,
    ));

    return $user;
}

function customerRows(): array
{
    return collect(Livewire::test(CustomersApp::class)->call('loadRows')->effects['returns'][0])->keyBy('name')->all();
}

function validCustomerData(array $overrides = []): array
{
    return [
        'name' => 'Akmal G\'ulomov',
        'status' => true,
        'phone' => '+998 90 123 45 67',
        'email' => null,
        'inn' => [],
        'address' => null,
        'note' => null,
        ...$overrides,
    ];
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-14 10:00'));
    Filament::setCurrentPanel('trade');
    prepayFixtures();
    $this->actingAs(customersPageUser(['ViewAny', 'View', 'Create', 'Update', 'Delete']));
});

it('renders the Mingle customers page under the trade breadcrumbs', function () {
    Livewire::test(ListCustomers::class)
        ->assertSuccessful()
        ->assertSeeLivewire(CustomersApp::class);

    expect(CustomerResource::getPages()['index']->getPage())->toBe(ListCustomers::class)
        ->and((new ListCustomers)->getBreadcrumbs())->toBe(['Торговля', 'Клиенты']);
});

it('forbids the customers page without the view permission', function () {
    $this->actingAs(customersPageUser(['Create']));

    Livewire::test(ListCustomers::class)->assertForbidden();
});

it('supplies the customers with their debt, contacts and permissions', function () {
    $this->travelTo(Carbon::parse('2026-10-20 10:00'));
    $debtor = Customer::query()->create([
        'name' => 'Jalil Jizzax', 'phone' => '901234567', 'email' => 'jalil@example.com', 'inn' => ['301234567', '987654321'],
        'address' => 'Baxmal, Jizzax', 'note' => 'Opt', 'status' => true,
    ]);
    $this->travelTo(Carbon::parse('2026-11-14 10:00'));
    $legacy = Customer::query()->create(['name' => 'Ozod aka', 'status' => false]);
    prepaySale($debtor, 1000, '2026-11-02');
    prepaySale($debtor, 50, '2026-11-03', Currency::USD_ID);
    prepayPayment($debtor, 400, '2026-11-05');
    $legacy->forceFill(['inn' => null])->save();

    $data = app(CustomersApp::class)->mingleData();
    $rows = collect($data['rows'])->keyBy('id');

    expect($rows->keys()->all())->toBe([$debtor->id, $legacy->id])
        ->and($rows[$debtor->id])->toMatchArray([
            'name' => 'Jalil Jizzax',
            'phone' => '901234567',
            'email' => 'jalil@example.com',
            'inn' => ['301234567', '987654321'],
            'address' => 'Baxmal, Jizzax',
            'note' => 'Opt',
            'status' => true,
            'created_at' => '2026-10-20',
            'debt_uzs' => 600.0,
            'debt_usd' => 50.0,
            'view_url' => CustomerResource::getUrl('view', ['record' => $debtor]),
            'can_pay' => true,
            'can_update' => true,
            'can_delete' => true,
        ])
        ->and($rows[$legacy->id])->toMatchArray(['inn' => [], 'status' => false, 'debt_uzs' => 0.0, 'debt_usd' => 0.0])
        ->and($data['month_start'])->toBe('2026-11-01')
        ->and($data['today'])->toBe('2026-11-14')
        ->and(collect($data['cashboxes'])->pluck('id')->all())->toBe([$this->cashbox->id])
        ->and($data['can'])->toBe(['create' => true, 'delete_any' => true]);
});

it('hides row actions the user is not allowed to use', function () {
    Customer::query()->create(['name' => 'Jalil Jizzax']);
    $this->actingAs(customersPageUser(['ViewAny']));

    expect(customerRows()['Jalil Jizzax'])->toMatchArray([
        'view_url' => null,
        'can_pay' => false,
        'can_update' => false,
        'can_delete' => false,
    ])
        ->and(app(CustomersApp::class)->mingleData()['can'])->toBe(['create' => false, 'delete_any' => false]);
});

it('creates a customer from the dialog with several INNs', function () {
    Livewire::test(CustomersApp::class)
        ->call('saveCustomer', validCustomerData([
            'name' => '  Akmal G\'ulomov  ',
            'email' => 'akmal@example.com',
            'inn' => [' 001234567 ', '987654321'],
            'address' => '  ',
            'note' => 'Opt narxda',
        ]))
        ->assertReturned(fn (array $result): bool => $result === ['success' => true, 'message' => 'Клиент «Akmal G\'ulomov» создан']);

    $customer = Customer::query()->sole();

    expect($customer->only(['name', 'phone', 'email', 'inn', 'address', 'note', 'status']))->toBe([
        'name' => 'Akmal G\'ulomov',
        'phone' => '+998 90 123 45 67',
        'email' => 'akmal@example.com',
        'inn' => ['001234567', '987654321'],
        'address' => null,
        'note' => 'Opt narxda',
        'status' => true,
    ])
        ->and(json_decode($customer->getRawOriginal('inn'), true, flags: JSON_THROW_ON_ERROR))->toBe(['001234567', '987654321']);
});

it('updates a customer from the dialog and clears the INNs', function () {
    $customer = Customer::query()->create(['name' => 'Old name', 'inn' => ['001234567'], 'note' => 'Old note']);

    Livewire::test(CustomersApp::class)
        ->call('saveCustomer', validCustomerData(['id' => $customer->id, 'name' => 'New name', 'status' => false, 'inn' => []]))
        ->assertReturned(fn (array $result): bool => $result === ['success' => true, 'message' => 'Клиент «New name» обновлён']);

    expect($customer->fresh()->only(['name', 'status', 'inn', 'note']))->toBe([
        'name' => 'New name',
        'status' => false,
        'inn' => [],
        'note' => null,
    ]);
});

it('rejects invalid customer data without saving it', function (array $overrides, string $field, string $message) {
    Livewire::test(CustomersApp::class)
        ->call('saveCustomer', validCustomerData($overrides))
        ->assertReturned(fn (array $result): bool => ! $result['success']
            && $result['message'] === $message
            && array_key_exists($field, $result['errors']));

    expect(Customer::query()->count())->toBe(0);
})->with([
    'missing name' => [['name' => '   '], 'name', 'Укажите имя клиента.'],
    'invalid email' => [['email' => 'not-an-email'], 'email', 'Укажите корректный email.'],
    'empty INN' => [['inn' => ['']], 'inn.0', 'ИНН не может быть пустым.'],
    'repeated INN' => [['inn' => ['001', '001']], 'inn.0', 'ИНН повторяется.'],
    'long INN' => [['inn' => [str_repeat('1', 51)]], 'inn.0', 'ИНН не должен быть длиннее 50 символов.'],
]);

it('requires the create permission to add a customer and the update permission to change one', function () {
    $customer = Customer::query()->create(['name' => 'Jalil Jizzax']);
    $this->actingAs(customersPageUser(['ViewAny', 'View']));

    Livewire::test(CustomersApp::class)
        ->call('saveCustomer', validCustomerData())
        ->assertForbidden();

    Livewire::test(CustomersApp::class)
        ->call('saveCustomer', validCustomerData(['id' => $customer->id, 'name' => 'Changed']))
        ->assertForbidden();

    expect(Customer::query()->pluck('name')->all())->toBe(['Jalil Jizzax']);
});

it('switches a customer off and on from the table', function () {
    $customer = Customer::query()->create(['name' => 'Jalil Jizzax', 'status' => true]);

    Livewire::test(CustomersApp::class)
        ->call('toggleStatus', $customer->id, false)
        ->assertReturned(false);

    expect($customer->fresh()->status)->toBeFalse();

    $this->actingAs(customersPageUser(['ViewAny', 'View']));

    Livewire::test(CustomersApp::class)
        ->call('toggleStatus', $customer->id, true)
        ->assertForbidden();

    expect($customer->fresh()->status)->toBeFalse();
});

it('exports the requested customers in the order shown', function () {
    Excel::fake();
    $first = Customer::query()->create(['name' => 'Ozod aka', 'phone' => '901234567', 'inn' => ['001', '002'], 'note' => '=1+1', 'status' => false]);
    $second = Customer::query()->create(['name' => 'Jalil Jizzax', 'address' => 'Jizzax']);
    prepaySale($second, 1000, '2026-11-02');

    Livewire::test(CustomersApp::class)->call('exportCustomers', [$first->id, $second->id]);

    Excel::assertDownloaded('klienty-2026-11-14.xlsx', fn (TableExport $export): bool => $export->array() === [
        [1, 'Ozod aka', '901234567', '', '001, 002', '', '=1+1', null, null, 'В архиве'],
        [2, 'Jalil Jizzax', '', '', '', 'Jizzax', '', 1000.0, null, 'Активный'],
    ]);
});

it('deletes a customer from the page and asks the app to reload', function () {
    $customer = Customer::query()->create(['name' => 'Jalil Jizzax']);

    Livewire::test(ListCustomers::class)
        ->callAction('delete', arguments: ['record' => $customer->id])
        ->assertDispatched('list-page-records-changed');

    expect(Customer::query()->count())->toBe(0);
});

it('keeps a customer who has sales and says why', function () {
    $customer = Customer::query()->create(['name' => 'Jalil Jizzax']);
    prepaySale($customer, 1000, '2026-11-02');

    Livewire::test(ListCustomers::class)
        ->callAction('delete', arguments: ['record' => $customer->id])
        ->assertNotified('У клиента есть продажи, поэтому его нельзя удалить');

    expect($customer->fresh())->not->toBeNull();
});

it('deletes the selected customers except those with sales', function () {
    $free = Customer::query()->create(['name' => 'Free']);
    $alsoFree = Customer::query()->create(['name' => 'Also free']);
    $withSales = Customer::query()->create(['name' => 'With sales']);
    prepaySale($withSales, 1000, '2026-11-02');

    Livewire::test(ListCustomers::class)
        ->callAction('deleteSelected', arguments: ['ids' => [$free->id, $alsoFree->id, $withSales->id]])
        ->assertNotified('Удалено клиентов: 2')
        ->assertDispatched('list-page-records-changed');

    expect(Customer::query()->pluck('name')->all())->toBe(['With sales']);
});

it('does not delete customers without the delete permission', function () {
    $customer = Customer::query()->create(['name' => 'Jalil Jizzax']);
    $this->actingAs(customersPageUser(['ViewAny', 'View']));

    Livewire::test(ListCustomers::class)
        ->assertActionHidden('deleteSelected')
        ->assertActionHidden('delete', ['record' => $customer->id]);

    expect($customer->fresh())->not->toBeNull();
});
