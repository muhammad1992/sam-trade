<?php

use Filament\Facades\Filament;
use Livewire\Livewire;
use Modules\Cash\Models\Currency;
use Modules\Inventory\Livewire\BatchReceiptApp;
use Modules\Trade\Import\DevicePackageImport;
use Modules\Trade\Livewire\OrderBarcodeApp;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;
use Modules\Trade\Models\Good;

beforeEach(function () {
    $currency = new Currency(['name' => 'UZS', 'code' => 'UZS']);
    $currency->id = Currency::UZS_ID;
    $currency->save();

    $this->good = new Good([
        'name' => '1 Фазный MA110P',
        'sort_order' => 0,
        'cost' => 1000,
        'price' => 2000,
        'currency_id' => Currency::UZS_ID,
        'status' => true,
    ]);
    $this->good->id = 1;
    $this->good->save();

    Filament::setCurrentPanel('trade');
});

it('injects the resolver into the order barcode scan action', function () {
    Livewire::test(OrderBarcodeApp::class)
        ->call('scanBarcode', '021250000901')
        ->assertReturned(fn (array $result): bool => $result['found'] === false
            && $result['item_id'] === $this->good->id);
});

it('injects the resolver into the receipt barcode scan action', function () {
    Livewire::test(BatchReceiptApp::class)
        ->call('scanBarcode', '021250000902')
        ->assertReturned(fn (array $result): bool => $result['found'] === false
            && $result['item_id'] === $this->good->id);
});

it('resolves the service dependency when importing device packages', function () {
    app(DevicePackageImport::class)->collection(collect([
        ['AKF13A016-09', null, '021250000903', 'C13A0169000001'],
    ]));

    $package = DevicePackage::query()->sole();
    $device = Device::query()->sole();

    expect($package->model_id)->toBe($this->good->id)
        ->and($device->model_id)->toBe($this->good->id)
        ->and($device->device_package_id)->toBe($package->id);
});
