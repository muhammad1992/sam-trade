<?php

use Laravel\Sanctum\Sanctum;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\Device;
use Modules\Trade\Models\DevicePackage;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    Sanctum::actingAs(mobileUser('storekeeper'));
});

it('scans a known package and returns its devices', function () {
    $good = mobileGood(['name' => '3 фазный МА309Р 80А', 'units_per_package' => 6]);
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C13A01610006827']);

    foreach (['023250110125', '023250110126'] as $barcode) {
        Device::create([
            'barcode' => $barcode,
            'factory_number' => $barcode,
            'model_id' => $good->id,
            'device_package_id' => $package->id,
            'status' => DeviceStatusEnum::InStock,
        ]);
    }

    $this->postJson('/api/mobile/v1/scan', ['barcode' => 'C13A01610006827'])
        ->assertOk()
        ->assertJsonPath('data.found', true)
        ->assertJsonPath('data.isPackage', true)
        ->assertJsonPath('data.item_id', $good->id)
        ->assertJsonPath('data.amount', 2)
        ->assertJsonPath('data.units_per_package', 6) // 2/6 — qisman korobka aniqlanishi mumkin
        ->assertJsonCount(2, 'data.barcodes');
});

it('returns a not-found package with isPackage true', function () {
    $this->postJson('/api/mobile/v1/scan', ['barcode' => 'C99999999'])
        ->assertOk()
        ->assertJsonPath('data.found', false)
        ->assertJsonPath('data.isPackage', true);
});

it('scans a known device', function () {
    $good = mobileGood(['units_per_package' => 6]);
    Device::create([
        'barcode' => '023250120001',
        'factory_number' => '023250120001',
        'model_id' => $good->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    $this->postJson('/api/mobile/v1/scan', ['barcode' => '023250120001'])
        ->assertOk()
        ->assertJsonPath('data.found', true)
        ->assertJsonPath('data.isPackage', false)
        ->assertJsonPath('data.item_id', $good->id)
        ->assertJsonPath('data.units_per_package', 6);
});

it('detects the model id from a barcode pattern when device is unknown', function () {
    // 02 3 25 0 ... => faza=3, modul=0 => goods.id 11
    $this->postJson('/api/mobile/v1/scan', ['barcode' => '023250110125'])
        ->assertOk()
        ->assertJsonPath('data.found', false)
        ->assertJsonPath('data.isPackage', false)
        ->assertJsonPath('data.item_id', 11);
});

it('returns unrecognized for an invalid barcode', function () {
    $this->postJson('/api/mobile/v1/scan', ['barcode' => '999'])
        ->assertOk()
        ->assertJsonPath('data.found', false)
        ->assertJsonMissingPath('data.item_id');
});

it('scans many barcodes in a batch', function () {
    $good = mobileGood();
    Device::create([
        'barcode' => '023250120001',
        'factory_number' => '023250120001',
        'model_id' => $good->id,
        'status' => DeviceStatusEnum::InStock,
    ]);

    $this->postJson('/api/mobile/v1/scan/batch', ['barcodes' => ['023250120001', '999']])
        ->assertOk()
        ->assertJsonCount(2, 'data.results')
        ->assertJsonPath('data.results.0.found', true)
        ->assertJsonPath('data.results.1.found', false);
});
