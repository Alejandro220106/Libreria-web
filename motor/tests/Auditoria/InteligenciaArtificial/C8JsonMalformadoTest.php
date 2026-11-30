<?php

use App\Application\Orders\NormalizeOrderAddress;
use App\Models\IntegrationLog;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

// C8 - Proyecto 1, apartados 6.8.2 y 6.8.3.
// Una respuesta JSON malformada debe ser rechazada
// aunque el proveedor responda con HTTP 200.

it('rejects malformed JSON returned by the AI provider', function () {

    Http::preventStrayRequests();

    Http::fake([
        '*/api/chat' => Http::response([
            'message' => [
                'content' => '{"provincia": "Alajuela", "canton":',
            ],
        ], 200),
    ]);

    $order = Order::create([
        'woo_id' => 987661,
        'status' => 'processing',
        'currency' => 'CRC',
        'total' => '27500.00',
        'lines' => [],
        'address_text' => 'Alajuela, San Carlos, Quesada, casa amarilla',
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
        ->toBe(200);
});