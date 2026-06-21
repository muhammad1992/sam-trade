<?php

use Laravel\Sanctum\Sanctum;
use Modules\Inventory\Models\Warehouse;
use Modules\Trade\Models\Customer;

require_once __DIR__.'/Helpers.php';

beforeEach(function () {
    Sanctum::actingAs(mobileUser('storekeeper'));
});

it('lists warehouses', function () {
    Warehouse::factory()->create(['name' => 'Склад']);

    $this->getJson('/api/mobile/v1/warehouses')
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => [['id', 'name']]]);
});

it('lists goods', function () {
    mobileGood(['units_per_package' => 6]);
    mobileGood();
    mobileGood();

    $this->getJson('/api/mobile/v1/goods')
        ->assertOk()
        ->assertJsonCount(3, 'data')
        ->assertJsonStructure(['data' => [['id', 'name', 'units_per_package']]]);
});

it('searches customers by name', function () {
    Customer::create(['name' => 'ООО СветТехно', 'phone' => '+998 99 555 44 33']);
    Customer::create(['name' => 'ИП Алиев Р.Т.']);

    $this->getJson('/api/mobile/v1/customers?'.http_build_query(['q' => 'Свет']))
        ->assertOk()
        ->assertJsonCount(1, 'data')
        ->assertJsonPath('data.0.name', 'ООО СветТехно');
});

it('creates a customer', function () {
    $this->postJson('/api/mobile/v1/customers', ['name' => 'Новый клиент', 'phone' => '+998 90 000 00 00'])
        ->assertCreated()
        ->assertJsonPath('data.name', 'Новый клиент');

    $this->assertDatabaseHas('customers', ['name' => 'Новый клиент']);
});

it('validates customer name is required', function () {
    $this->postJson('/api/mobile/v1/customers', ['phone' => '+998'])
        ->assertStatus(422);
});
