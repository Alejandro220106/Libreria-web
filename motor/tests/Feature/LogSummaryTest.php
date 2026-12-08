<?php

use Src\IntegrationLog\Infrastructure\Persistence\Models\IntegrationLog;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

beforeEach(function () {
    $this->travelTo('2026-11-10 12:00:00');
    actingAsRole();

    $log = fn (string $system, string $status, int $ms, string $at) => IntegrationLog::factory()->create([
        'system' => $system, 'status' => $status, 'duration_ms' => $ms, 'logged_at' => $at, 'error' => $status === 'success' ? null : 'boom',
    ]);

    $log('store', 'success', 100, '2026-11-10 10:00:00');
    $log('store', 'invalid_signature', 10, '2026-11-10 10:05:00');
    $log('connector', 'success', 300, '2026-11-10 11:00:00');
    $log('connector', 'failure', 500, '2026-11-10 11:30:00');
    $log('ai', 'duplicate', 0, '2026-11-10 11:40:00');
    // Older than 24 hours: left out by default.
    $log('connector', 'failure', 900, '2026-11-08 09:00:00');
});

it('summarizes the last 24 hours by default', function () {
    $this->getJson('/api/v1/bitacora/resumen')
        ->assertOk()
        ->assertJsonPath('total', 5)
        ->assertJsonPath('fallos', 1)
        ->assertJsonPath('tasa_fallo', 0.2);
});

it('groups volume, failure rate and average duration per system', function () {
    $systems = collect($this->getJson('/api/v1/bitacora/resumen')->json('sistemas'))->keyBy('sistema');

    expect($systems->keys()->all())->toBe(['tienda', 'conector', 'ia', 'heredado'])
        ->and($systems['conector']['total'])->toBe(2)
        ->and($systems['conector']['por_estado']['fallo'])->toBe(1)
        ->and($systems['conector']['tasa_fallo'])->toBe(0.5)
        ->and($systems['conector']['duracion_promedio_ms'])->toBe(400)
        ->and($systems['tienda']['por_estado']['firma_invalida'])->toBe(1)
        ->and($systems['heredado']['total'])->toBe(0);
});

it('lists recent failures and invalid signatures, newest first', function () {
    $errors = $this->getJson('/api/v1/bitacora/resumen')->json('errores_recientes');

    expect(array_column($errors, 'estado'))->toBe(['fallo', 'firma_invalida']);
});

it('accepts a custom date range', function () {
    // Rows are stored in the app's zone (Costa Rica, -06:00).
    $this->getJson('/api/v1/bitacora/resumen?'.http_build_query(['desde' => '2026-11-01T00:00:00-06:00', 'hasta' => '2026-11-10T12:00:00-06:00']))
        ->assertOk()
        ->assertJsonPath('total', 6)
        ->assertJsonPath('fallos', 2);
});

it('requires a token', function () {
    app('auth')->forgetGuards();

    $this->getJson('/api/v1/bitacora/resumen')->assertUnauthorized();
});

it('rejects an invalid date with a 422', function () {
    $this->getJson('/api/v1/bitacora/resumen?desde=ayer')
        ->assertStatus(422)
        ->assertJsonPath('error.detalles.0.campo', 'desde');
});

it('serves the dashboard page', function () {
    $this->get('/dashboard')->assertOk()->assertSee('/api/v1/bitacora/resumen');
});
