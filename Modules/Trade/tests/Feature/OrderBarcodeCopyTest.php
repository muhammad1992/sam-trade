<?php

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Support\Carbon;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Trade\Enums\OrderStatusesEnum;
use Modules\Trade\Filament\Resources\OrderResource\Pages\BarcodeOrderPage;
use Modules\Trade\Livewire\OrderBarcodeApp;
use Spatie\Permission\Models\Permission;

require_once __DIR__.'/CustomerAccountingHelpers.php';

function orderCopyUser(array $abilities): User
{
    $user = User::factory()->create();
    $user->givePermissionTo(array_map(fn (string $ability): Permission => Permission::findOrCreate("{$ability}:Order", 'web'), $abilities));

    return $user;
}

beforeEach(function () {
    $this->travelTo(Carbon::parse('2026-11-14 10:00'));
    Filament::setCurrentPanel('trade');
    prepayFixtures();
    $this->actingAs(orderCopyUser(['ViewAny', 'View', 'Create', 'Update']));
    $this->customer = prepayCustomer('Jalil Jizzax');
    $this->source = prepaySale($this->customer, 3000, '2026-11-02', Currency::UZS_ID, 3);
    $this->source->update(['note' => 'Доставка до склада', 'discount' => 100, 'status' => OrderStatusesEnum::COMPLETED]);
    prepayPayment($this->customer, 2900, '2026-11-02', $this->source);
});

it('prefills a new sale from an existing one without its payments and devices', function () {
    $data = Livewire::test(OrderBarcodeApp::class, ['copyFromOrderId' => $this->source->id])->instance()->mingleData();

    expect($data['orderId'])->toBeNull()
        ->and($data['copiedFromOrderId'])->toBe($this->source->id)
        ->and($data['orderData'])->toMatchArray([
            'id' => null,
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'currency_id' => Currency::UZS_ID,
            'date' => '2026-11-14',
            'status' => OrderStatusesEnum::NEW->value,
            'note' => 'Доставка до склада',
            'payments' => [],
            'changes' => [],
        ])
        ->and($data['orderData']['items'])->toHaveCount(1)
        ->and($data['orderData']['items'][0])->toMatchArray(['item_id' => $this->good->id, 'barcodes' => ''])
        ->and((float) $data['orderData']['items'][0]['amount'])->toBe(3.0)
        ->and((float) $data['orderData']['items'][0]['price'])->toBe(1000.0);
});

it('passes the copy query parameter only to a new sale', function () {
    Livewire::withQueryParams(['copy' => $this->source->id])
        ->test(BarcodeOrderPage::class)
        ->assertSet('copyFromOrderId', $this->source->id);

    Livewire::withQueryParams(['copy' => $this->source->id])
        ->test(BarcodeOrderPage::class, ['record' => $this->source->id])
        ->assertSet('copyFromOrderId', null);
});

it('does not copy a sale the user cannot view', function () {
    $this->actingAs(orderCopyUser(['ViewAny', 'Create']));

    $data = Livewire::test(OrderBarcodeApp::class, ['copyFromOrderId' => $this->source->id])->instance()->mingleData();

    expect($data['orderData'])->toBeNull()
        ->and($data['copiedFromOrderId'])->toBeNull();
});
