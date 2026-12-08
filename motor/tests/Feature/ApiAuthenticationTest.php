<?php

use App\Models\User;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

// Brief 4.3: every route except /tokens and the webhook needs a Sanctum token.
dataset('protected routes', [
    'productos' => '/api/v1/productos',
    'pedido' => '/api/v1/pedidos/1',
    'bitacora' => '/api/v1/bitacora',
]);

it('answers 401 in the error format without a token', function (string $uri) {
    $this->getJson($uri)
        ->assertUnauthorized()
        ->assertJsonPath('error.codigo', 'no_autenticado');
})->with('protected routes');

it('answers 401 with an invalid token', function (string $uri) {
    $this->withToken('1|not-a-real-token')
        ->getJson($uri)
        ->assertUnauthorized()
        ->assertJsonPath('error.codigo', 'no_autenticado');
})->with('protected routes');

it('answers 401 even when the client does not ask for JSON', function () {
    $this->get('/api/v1/productos')
        ->assertUnauthorized()
        ->assertJsonPath('error.codigo', 'no_autenticado');
});

it('lets a request with a real token through', function () {
    $token = User::factory()->create()->createToken('api')->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/productos')
        ->assertOk();
});
