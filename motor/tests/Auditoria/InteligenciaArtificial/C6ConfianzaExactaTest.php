<?php

use App\Application\Orders\NormalizeOrderAddress;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

// C6 - Proyecto 1, apartado 6.8.3.
// Una respuesta valida con confianza exactamente igual
// a 0.85 debe ser aceptada.

it('accepts a valid AI response with confidence exactly 0.85', function () {

    Http::preventStrayRequests();

    $normalizedAddress = [
        'provincia' => 'Alajuela',
        'canton' => 'San Carlos',
        'distrito' => 'Quesada',
        'otras_senas' => 'Casa blanca',
        'confianza' => 0.85,
    ];

    Http::fake([
        '*/api/chat' => Http::response([
            'message' => [
                'content' => json_encode($normalizedAddress),
            ],
        ], 200),
    ]);

    $order = Order::create([
        'woo_id' => 987659,
        'status' => 'processing',
        'currency' => 'CRC',
        'total' => '21000.00',
        'lines' => [],
        'address_text' => 'Alajuela, San Carlos, Quesada, casa blanca',
        'address_status' => 'unprocessed',
        'ordered_at' => now(),
        'synced_at' => now(),
    ]);

    app(NormalizeOrderAddress::class)->handle($order->id);

    $order = $order->fresh();

    Http::assertSentCount(1);

    expect($order->address_status)
        ->toBe('normalized')
        ->and($order->address_normalized)
        ->toMatchArray($normalizedAddress);
});