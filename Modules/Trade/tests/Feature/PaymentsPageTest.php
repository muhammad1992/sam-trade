<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Maatwebsite\Excel\Facades\Excel;
use Modules\Inventory\Export\InventoryTableExport;
use Modules\Trade\Filament\Resources\Payments\Pages\ListPayments;
use Modules\Trade\Filament\Resources\Payments\PaymentResource;
use Modules\Trade\Livewire\PaymentsApp;
use Modules\Trade\Models\OrderPayment;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerAccountingHelpers.php';

function paymentsPageUser(array $abilities): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(array_map(
        fn (string $ability): Permission => Permission::findOrCreate("{$ability}:OrderPayment", 'web'),
        $abilities,
    ));

    return $user;
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-14 10:00'));
    Filament::setCurrentPanel('trade');
    prepayFixtures();
    $this->actingAs(paymentsPageUser(['ViewAny', 'View', 'Create', 'Update', 'Delete']));
    $this->customer = prepayCustomer('Jalil Jizzax');
    $this->otherCustomer = prepayCustomer('Ozod aka');
});

it('renders the Mingle payments page under the finance breadcrumbs', function () {
    Livewire::test(ListPayments::class)
        ->assertSuccessful()
        ->assertSeeLivewire(PaymentsApp::class);

    expect(PaymentResource::getPages()['index']->getPage())->toBe(ListPayments::class)
        ->and((new ListPayments)->getBreadcrumbs())->toBe(['Финансы', 'Платежи']);
});

it('forbids the payments page without the view permission', function () {
    $this->actingAs(paymentsPageUser(['Create']));

    Livewire::test(ListPayments::class)->assertForbidden();
});

it('supplies customers, cashboxes, currencies and the create link to the page', function () {
    $data = app(PaymentsApp::class)->mingleData();

    expect(collect($data['customers'])->pluck('name')->all())->toBe(['Jalil Jizzax', 'Ozod aka'])
        ->and(collect($data['cashboxes'])->pluck('id')->all())->toBe([$this->cashbox->id])
        ->and($data['base_currency_id'])->toBe(1)
        ->and($data['today'])->toBe('2026-11-14')
        ->and($data['urls']['create'])->toBe(PaymentResource::getUrl('create'))
        ->and($data['can']['delete_any'])->toBeTrue();
});

it('loads the payments of the period with their kind, customer and links', function () {
    $sale = prepaySale($this->customer, 1000, '2026-11-02');
    $orderPayment = prepayPayment($this->customer, 400, '2026-11-03', $sale);
    $debtPayment = prepayPayment($this->customer, 300, '2026-11-05');
    $prepayment = prepayPayment($this->otherCustomer, 250, '2026-11-06');
    prepayPayment($this->otherCustomer, 99, '2026-10-20');
    prepayPayment($this->otherCustomer, 98, '2026-10-31');

    $result = Livewire::test(PaymentsApp::class)->call('loadRows', '2026-11-01', '2026-11-30')->effects['returns'][0];
    $rows = collect($result['rows'])->keyBy('id');

    expect(array_keys($rows->all()))->toBe([$prepayment->id, $debtPayment->id, $orderPayment->id])
        ->and($result['previous_count'])->toBe(2)
        ->and($rows[$orderPayment->id])->toMatchArray([
            'kind' => PaymentsApp::KIND_ORDER,
            'customer_name' => 'Jalil Jizzax',
            'order_id' => $sale->id,
            'amount' => 400,
            'currency' => 'UZS',
            'cashbox_id' => $this->cashbox->id,
            'view_url' => PaymentResource::getUrl('view', ['record' => $orderPayment]),
            'edit_url' => PaymentResource::getUrl('edit', ['record' => $orderPayment]),
            'can_delete' => true,
        ])
        ->and($rows[$debtPayment->id]['kind'])->toBe(PaymentsApp::KIND_DEBT)
        ->and($rows[$prepayment->id]['kind'])->toBe(PaymentsApp::KIND_PREPAYMENT)
        ->and($rows[$prepayment->id]['order_id'])->toBeNull();
});

it('hides row actions the user is not allowed to use', function () {
    prepayPayment($this->customer, 300, '2026-11-05');
    $this->actingAs(paymentsPageUser(['ViewAny']));

    $result = Livewire::test(PaymentsApp::class)->call('loadRows', '2026-11-01', '2026-11-30')->effects['returns'][0];

    expect($result['rows'][0])->toMatchArray(['view_url' => null, 'edit_url' => null, 'can_delete' => false])
        ->and(app(PaymentsApp::class)->mingleData()['urls']['create'])->toBeNull();
});

it('rejects an invalid period', function () {
    Livewire::test(PaymentsApp::class)
        ->call('loadRows', '2026-11-30', '2026-11-01')
        ->assertHasErrors('date_to');
});

it('exports the requested payments in the order shown', function () {
    Excel::fake();
    $sale = prepaySale($this->customer, 1000, '2026-11-02');
    $first = prepayPayment($this->customer, 400, '2026-11-03', $sale);
    $second = prepayPayment($this->otherCustomer, 250, '2026-11-06');
    $second->update(['note' => '=1+1']);

    Livewire::test(PaymentsApp::class)->call('exportPayments', [$second->id, $first->id]);

    Excel::assertDownloaded('platezhi-2026-11-14.xlsx', fn (InventoryTableExport $export): bool => $export->array() === [
        [1, $second->id, '06.11.2026', 'Ozod aka', '', 250.0, 'UZS', $this->cashbox->name, '=1+1'],
        [2, $first->id, '03.11.2026', 'Jalil Jizzax', 'Заказ #'.$sale->id, 400.0, 'UZS', $this->cashbox->name, ''],
    ]);
});

it('deletes a payment from the page and asks the app to reload', function () {
    $payment = prepayPayment($this->customer, 300, '2026-11-05');

    Livewire::test(ListPayments::class)
        ->callAction('delete', arguments: ['record' => $payment->id])
        ->assertDispatched('inventory-records-changed');

    expect($payment->fresh()->trashed())->toBeTrue();
});

it('deletes the selected payments and recalculates the customer debt', function () {
    $sale = prepaySale($this->customer, 1000, '2026-11-02');
    $payments = collect([300, 200])->map(fn (int $amount): OrderPayment => prepayPayment($this->customer, $amount, '2026-11-05'));
    $kept = prepayPayment($this->customer, 100, '2026-11-06');

    expect(prepayState($sale)['paid'])->toBe(600.0);

    Livewire::test(ListPayments::class)
        ->callAction('deleteSelected', arguments: ['ids' => $payments->pluck('id')->all()])
        ->assertNotified('Удалено платежей: 2')
        ->assertDispatched('inventory-records-changed');

    expect(OrderPayment::query()->pluck('id')->all())->toBe([$kept->id])
        ->and(prepayState($sale)['paid'])->toBe(100.0);
});

it('does not delete payments without the delete permission', function () {
    $payment = prepayPayment($this->customer, 300, '2026-11-05');
    $this->actingAs(paymentsPageUser(['ViewAny']));

    Livewire::test(ListPayments::class)
        ->assertActionHidden('deleteSelected')
        ->assertActionHidden('delete', ['record' => $payment->id]);

    expect($payment->fresh()->trashed())->toBeFalse();
});
