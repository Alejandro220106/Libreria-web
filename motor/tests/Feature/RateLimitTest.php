<?php

use App\Models\User;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

// Brief 4.6 (f): going over the POST /tokens limit answers 429.
it('answers 429 with Retry-After after five token requests from one IP', function () {
    $credentials = ['email' => 'nobody@example.test', 'password' => 'wrong'];

    foreach (range(1, 5) as $attempt) {
        $this->postJson('/api/v1/tokens', $credentials)->assertUnauthorized();
    }

    $this->postJson('/api/v1/tokens', $credentials)
        ->assertTooManyRequests()
        ->assertHeader('Retry-After')
        ->assertJsonPath('error.codigo', 'limite_excedido');
});

it('limits the API per token', function () {
    config()->set('api.rate_limits.api', 2);
    $user = User::factory()->create();
    $first = $user->createToken('one')->plainTextToken;
    $second = $user->createToken('two')->plainTextToken;

    $this->withToken($first)->getJson('/api/v1/productos')->assertOk();
    $this->withToken($first)->getJson('/api/v1/productos')->assertOk();
    $this->withToken($first)->getJson('/api/v1/productos')
        ->assertTooManyRequests()
        ->assertHeader('Retry-After');

    // Another token has its own counter.
    $this->app['auth']->forgetGuards();
    $this->withToken($second)->getJson('/api/v1/productos')->assertOk();
});

it('limits the webhook to its own per-minute budget', function () {
    config()->set('api.rate_limits.webhooks', 1);

    // Signature is not valid, but the request still counts toward the limit.
    $this->postJson('/api/v1/webhooks/woocommerce', []);

    $this->postJson('/api/v1/webhooks/woocommerce', [])
        ->assertTooManyRequests()
        ->assertJsonPath('error.codigo', 'limite_excedido');
});
