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
        ->assertJsonPath('data.package_barcode', null)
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

it('returns the parent box of any scanned device without expanding or changing it', function () {
    $good = mobileGood(['units_per_package' => 6]);
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C13A01610006827']);

    foreach ([DeviceStatusEnum::InStock, DeviceStatusEnum::Reserved, DeviceStatusEnum::Sold] as $index => $status) {
        $barcode = '02325012000'.($index + 1);
        $device = mobileStockDevice($good->id, $barcode, $status);
        $device->update(['device_package_id' => $package->id]);

        $this->postJson('/api/mobile/v1/scan', ['barcode' => $barcode, 'mode' => 'prodaja'])
            ->assertOk()
            ->assertJsonPath('data.found', true)
            ->assertJsonPath('data.isPackage', false)
            ->assertJsonPath('data.barcode', $barcode)
            ->assertJsonPath('data.package_barcode', $package->barcode)
            ->assertJsonPath('data.status', $status->value)
            ->assertJsonMissingPath('data.barcodes');

        expect($device->refresh()->status)->toBe($status)
            ->and($device->device_package_id)->toBe($package->id);
    }
});

it('uses the current box after reassignment and returns null after detaching', function () {
    $good = mobileGood();
    $first = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C100']);
    $second = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C200']);
    $device = mobileStockDevice($good->id, '023250120001');

    foreach ([$first, $second, null] as $package) {
        $device->update(['device_package_id' => $package?->id]);
        $this->postJson('/api/mobile/v1/scan', ['barcode' => $device->barcode])
            ->assertOk()
            ->assertJsonPath('data.package_barcode', $package?->barcode);
    }
});

it('returns each devices own box in a mixed scan batch', function () {
    $good = mobileGood();
    $first = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C100']);
    $second = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C200']);
    $barcodes = ['023250120001', '023250120002', '023250120003'];

    foreach ([$first, $second, null] as $index => $package) {
        $device = mobileStockDevice($good->id, $barcodes[$index]);
        $device->update(['device_package_id' => $package?->id]);
    }

    $this->postJson('/api/mobile/v1/scan/batch', ['barcodes' => [...$barcodes, '999'], 'mode' => 'prodaja'])
        ->assertOk()
        ->assertJsonCount(4, 'data.results')
        ->assertJsonPath('data.results.0.package_barcode', 'C100')
        ->assertJsonPath('data.results.1.package_barcode', 'C200')
        ->assertJsonPath('data.results.2.package_barcode', null)
        ->assertJsonPath('data.results.3.found', false)
        ->assertJsonMissingPath('data.results.3.package_barcode');
});

it('returns every package device with its status in the same order as barcodes', function () {
    $good = mobileGood(['units_per_package' => 6]);
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C100']);
    $statuses = [
        '023250120001' => DeviceStatusEnum::Pending,
        '023250120002' => DeviceStatusEnum::InStock,
        '023250120003' => DeviceStatusEnum::Sold,
        '023250120004' => DeviceStatusEnum::Returned,
    ];

    foreach ($statuses as $barcode => $status) {
        mobileStockDevice($good->id, $barcode, $status)->update(['device_package_id' => $package->id]);
    }

    $data = $this->postJson('/api/mobile/v1/scan', ['barcode' => 'C100'])
        ->assertOk()
        ->assertJsonPath('data.found', true)
        ->assertJsonCount(4, 'data.devices')
        ->json('data');

    expect(array_column($data['devices'], 'barcode'))->toBe($data['barcodes'])
        ->and(array_column($data['devices'], 'status', 'barcode'))
        ->toEqual(array_map(fn (DeviceStatusEnum $status): int => $status->value, $statuses));
});

it('returns an empty device list for a package without devices', function () {
    $good = mobileGood();
    DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C100']);

    $this->postJson('/api/mobile/v1/scan', ['barcode' => 'C100'])
        ->assertOk()
        ->assertJsonPath('data.found', true)
        ->assertJsonPath('data.barcodes', [])
        ->assertJsonPath('data.devices', []);
});

it('returns package device statuses inside a scan batch', function () {
    $good = mobileGood();
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C100']);
    mobileStockDevice($good->id, '023250120001', DeviceStatusEnum::Pending)->update(['device_package_id' => $package->id]);

    $this->postJson('/api/mobile/v1/scan/batch', ['barcodes' => ['C100', 'C999']])
        ->assertOk()
        ->assertJsonPath('data.results.0.devices', [['barcode' => '023250120001', 'status' => 0]])
        ->assertJsonMissingPath('data.results.1.devices');
});
