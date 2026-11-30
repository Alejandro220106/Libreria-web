<?php

use App\Application\Orders\NormalizeOrderAddress;
use App\Models\IntegrationLog;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

// C7 - Proyecto 1, apartado 6.8.3.
// Un fallo del proveedor debe dejar la direccion
// pendiente de revision y registrar el error.

it('handles an HTTP 500 error from the AI provider', function () {

    Http::preventStrayRequests();

    Http::fake([
        '*/api/chat' => Http::response([
            'error' => 'Internal Server Error',
        ], 500),
    ]);

    $order = Order::create([
        'woo_id' => 987660,
        'status' => 'processing',
        'currency' => 'CRC',
        'total' => '24500.00',
        'lines' => [],
        'address_text' => 'Alajuela, San Carlos, Quesada, casa roja',
        'address_status' => 'unprocessed',
        'ordered_at' => now(),
        'synced_at' => now(),
    ]);

    app(NormalizeOrderAddress::class)->handle($order->id);

    $order = $order->fresh();

    Http::assertSentCount(1);

    expect($order->address_status)
        ->toBe('pending_review')
        ->and($order->address_normalized)
        ->toBeNull();

    $log = IntegrationLog::query()
        ->where('correlation_id', (string) $order->woo_id)
        ->where('operation', 'normalize_address')
        ->sole();

    expect($log->status->value)
        ->toBe('failure')
        ->and((int) $log->http_code)
        ->toBe(500);
});