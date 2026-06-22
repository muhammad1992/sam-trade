<?php

use Laravel\Sanctum\Sanctum;

require_once __DIR__.'/Helpers.php';

it('allows a storekeeper to login and returns a token', function () {
    $user = mobileUser('storekeeper');

    $this->postJson('/api/mobile/v1/auth/login', [
        'username' => $user->username,
        'password' => 'secret',
    ])
        ->assertOk()
        ->assertJsonPath('success', true)
        ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'username', 'roles' => [['name', 'label']]]]])
        ->assertJsonPath('data.user.roles.0.name', 'storekeeper')
        ->assertJsonPath('data.user.roles.0.label', 'Складщик');
});

it('allows a director to login', function () {
    $user = mobileUser('director');

    $this->postJson('/api/mobile/v1/auth/login', [
        'username' => $user->username,
        'password' => 'secret',
    ])->assertOk()->assertJsonPath('success', true);
});

it('rejects a wrong password with 401', function () {
    $user = mobileUser('storekeeper');

    $this->postJson('/api/mobile/v1/auth/login', [
        'username' => $user->username,
        'password' => 'wrong',
    ])->assertUnauthorized()->assertJsonPath('code', 'INVALID_CREDENTIALS');
});

it('forbids a non-allowed role with 403', function () {
    $user = mobileUser('seller');

    $this->postJson('/api/mobile/v1/auth/login', [
        'username' => $user->username,
        'password' => 'secret',
    ])->assertForbidden()->assertJsonPath('code', 'ROLE_FORBIDDEN');
});

it('requires authentication for the me endpoint', function () {
    $this->getJson('/api/mobile/v1/auth/me')->assertUnauthorized();
});

it('returns the current user from the me endpoint', function () {
    $user = mobileUser('director');
    Sanctum::actingAs($user);

    $this->getJson('/api/mobile/v1/auth/me')
        ->assertOk()
        ->assertJsonPath('data.username', $user->username);
});

it('blocks a token whose role lost access', function () {
    $user = mobileUser('admin'); // ruxsatsiz rol
    Sanctum::actingAs($user);

    $this->getJson('/api/mobile/v1/auth/me')
        ->assertForbidden()
        ->assertJsonPath('code', 'ROLE_FORBIDDEN');
});
