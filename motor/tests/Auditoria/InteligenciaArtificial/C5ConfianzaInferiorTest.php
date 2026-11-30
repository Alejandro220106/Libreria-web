<?php

use App\Application\Orders\NormalizeOrderAddress;
use App\Models\IntegrationLog;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

// C5 - Proyecto 1, apartado 6.8.3.
// Una confianza inferior a 0.85 requiere revision manual.

it('rejects an AI response with confidence below 0.85', function () {

    Http::preventStrayRequests();

    Http::fake([
        '*/api/chat' => Http::response([
            'message' => [
                'content' => json_encode([
                    'provincia' => 'Alajuela',
                    'canton' => 'San Carlos',
                    'distrito' => 'Quesada',
                    'otras_senas' => 'Casa azul',
                    'confianza' => 0.84,
                ]),
            ],
        ], 200),
    ]);

    $order = Order::create([
        'woo_id' => 987658,
        'status' => 'processing',
        'currency' => 'CRC',
        'total' => '18500.00',
        'lines' => [],
        'address_text' => 'Alajuela, San Carlos, Quesada, casa azul',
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

    expect(
        IntegrationLog::query()
            ->where('correlation_id', (string) $order->woo_id)
            ->where('operation', 'normalize_address')
            ->where('status', 'failure')
            ->exists()
    )->toBeTrue();
});