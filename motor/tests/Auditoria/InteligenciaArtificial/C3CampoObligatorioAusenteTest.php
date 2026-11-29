
<?php

use App\Application\Orders\NormalizeOrderAddress;
use App\Models\IntegrationLog;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Support\RefreshDatabaseAsOwner;

uses(TestCase::class, RefreshDatabaseAsOwner::class);

it('rejects an AI response missing the required district field', function () {

    Http::preventStrayRequests();

    Http::fake([
        '*/api/chat' => Http::response([
            'message' => [
                'content' => json_encode([
                    'provincia' => 'Alajuela',
                    'canton' => 'San Carlos',
                    // Falta el campo obligatorio distrito.
                    'otras_senas' => 'Casa verde',
                    'confianza' => 0.95,
                ]),
            ],
        ], 200),
    ]);

    $order = Order::create([
        'woo_id' => 987655,
        'status' => 'processing',
        'currency' => 'CRC',
        'total' => '16900.00',
        'lines' => [],
        'address_text' => 'Ciudad Quesada, casa verde',
        'address_status' => 'unprocessed',
        'ordered_at' => now(),
        'synced_at' => now(),
    ]);

    app(NormalizeOrderAddress::class)->handle($order->id);

    $order = $order->fresh();

    expect($order->address_status)
        ->toBe('pending_review')
        ->and($order->address_normalized)
        ->toBeNull()
        ->and(IntegrationLog::query()->sole()->status->value)
        ->toBe('failure');
});
