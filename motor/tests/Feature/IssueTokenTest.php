<?php

use App\Models\User;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

it('returns a bearer token for valid credentials', function () {
    User::factory()->administrator()->create([
        'email' => 'admin@example.test',
        'password' => 'admin-secret',
    ]);

    $response = $this->postJson('/api/v1/tokens', [
        'email' => 'admin@example.test',
        'password' => 'admin-secret',
    ]);

    $response->assertCreated()
        ->assertJsonPath('tipo', 'Bearer')
        ->assertJsonPath('rol', 'administrador');

    expect(User::first()->tokens()->count())->toBe(1);
});

it('answers 401 in the error format for a wrong password', function () {
    User::factory()->create(['email' => 'operator@example.test', 'password' => 'right']);

    $this->postJson('/api/v1/tokens', ['email' => 'operator@example.test', 'password' => 'wrong'])
        ->assertUnauthorized()
        ->assertJsonPath('error.codigo', 'no_autenticado');
});

it('answers 401 for an unknown email', function () {
    $this->postJson('/api/v1/tokens', ['email' => 'nobody@example.test', 'password' => 'x'])
        ->assertUnauthorized();
});

it('answers 422 when the fields are missing', function () {
    $this->postJson('/api/v1/tokens', [])
        ->assertUnprocessable();
});
