<?php

use Carbon\CarbonImmutable;
use Laravel\Sanctum\Sanctum;
use Modules\Trade\Enums\DeviceStatusEnum;
use Modules\Trade\Models\DevicePackage;

require_once __DIR__.'/Helpers.php';

it('pages the full catalog with stable integer fields and a null last cursor', function (string $kind) {
    Sanctum::actingAs(mobileUser());
    $good = mobileGood();
    $package = DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C1']);
    $models = [];
    for ($i = 0; $i < 3; $i++) {
        if ($kind === 'devices') {
            $model = mobileStockDevice($good->id, '02100000'.$i, DeviceStatusEnum::from($i));
            $model->update(['device_package_id' => $i === 0 ? $package->id : null]);
        } else {
            $model = $i === 0 ? $package : DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C'.($i + 1)]);
        }
        $models[] = $model;
    }
    $data = $this->getJson('/api/mobile/v1/catalog/'.$kind.'?limit=2')->assertOk()->assertJsonPath('success', true)->json('data');
    expect($data['items'])->toHaveCount(2)
        ->and($data['next_after_id'])->toBe($models[1]->id)
        ->and($data['items'][0])->toBe($kind === 'devices' ? [
            'id' => $models[0]->id, 'barcode' => $models[0]->barcode, 'model_id' => $good->id,
            'status' => 0, 'package_id' => $package->id,
        ] : ['id' => $package->id, 'barcode' => 'C1', 'model_id' => $good->id]);
    expect(CarbonImmutable::parse($data['server_time'])->toIso8601String())->toBe($data['server_time']);
    $last = $this->getJson('/api/mobile/v1/catalog/'.$kind.'?limit=2&after_id='.$data['next_after_id'])
        ->assertOk()->assertJsonCount(1, 'data.items')->assertJsonPath('data.next_after_id', null)->json('data.items.0');
    expect($last['id'])->toBe($models[2]->id);
    if ($kind === 'devices') {
        expect($last['package_id'])->toBeNull()->and($last['status'])->toBe(2);
    }
    $this->getJson('/api/mobile/v1/catalog/'.$kind.'?after_id='.$models[2]->id)
        ->assertOk()->assertJsonCount(0, 'data.items')->assertJsonPath('data.next_after_id', null);
})->with(['packages', 'devices']);

it('uses an inclusive ten minute overlap in app timezone', function (string $kind) {
    Sanctum::actingAs(mobileUser('director'));
    config(['app.timezone' => 'Asia/Tashkent']);
    date_default_timezone_set('Asia/Tashkent');
    $good = mobileGood();
    $ids = [];
    foreach (['14:49:59', '14:50:00', '14:55:00', '15:01:00'] as $i => $time) {
        $model = $kind === 'packages'
            ? DevicePackage::create(['model_id' => $good->id, 'barcode' => 'C'.$i])
            : mobileStockDevice($good->id, '02100000'.$i, DeviceStatusEnum::Sold);
        $model->updated_at = '2026-09-25 '.$time;
        $model->save();
        $ids[] = $model->id;
    }
    $since = urlencode('2026-09-25T10:00:00+00:00');
    $items = $this->getJson('/api/mobile/v1/catalog/'.$kind.'?since='.$since)
        ->assertOk()->assertJsonCount(3, 'data.items')->json('data.items');
    expect(array_column($items, 'id'))->toBe(array_slice($ids, 1));
})->with(['packages', 'devices']);

it('rejects invalid catalog parameters', function (string $query, string $field) {
    Sanctum::actingAs(mobileUser());
    foreach (['packages', 'devices'] as $kind) {
        $this->getJson('/api/mobile/v1/catalog/'.$kind.'?'.$query)
            ->assertUnprocessable()->assertJsonValidationErrors($field);
    }
})->with([
    ['since=tomorrow', 'since'], ['since=2026-09-25', 'since'], ['since=invalid', 'since'],
    ['since=2026-02-30T12%3A00%3A00Z', 'since'],
    ['after_id=-1', 'after_id'], ['after_id=1.5', 'after_id'], ['after_id=abc', 'after_id'],
    ['limit=0', 'limit'], ['limit=10001', 'limit'], ['limit=foo', 'limit'],
]);

it('accepts optional since and page defaults', function () {
    Sanctum::actingAs(mobileUser());
    foreach (['', '?since=', '?since=2026-09-25T12%3A00%3A00Z&limit=10000&after_id=0'] as $query) {
        $this->getJson('/api/mobile/v1/catalog/packages'.$query)->assertOk()->assertJsonPath('data.next_after_id', null);
    }
});

it('requires a token', function (string $kind) {
    $this->getJson('/api/mobile/v1/catalog/'.$kind)->assertUnauthorized();
})->with(['packages', 'devices']);

it('rejects roles without mobile access', function (string $kind) {
    Sanctum::actingAs(mobileUser('seller'));
    $this->getJson('/api/mobile/v1/catalog/'.$kind)->assertForbidden();
})->with(['packages', 'devices']);
