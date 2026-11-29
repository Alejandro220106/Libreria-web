
<?php

use App\Application\Orders\NormalizeOrderAddress;
use App\Models\IntegrationLog;
use App\Models\Order;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;
use Tests\Support\RefreshDatabaseAsOwner;

uses(TestCase::class, RefreshDatabaseAsOwner::class);

it('rejects additional properties in the AI response', function () {

    Http::preventStrayRequests();

    Http::fake([
        '*/api/chat' => Http::response([
            'message' => [
                'content' => json_encode([
                    'provincia' => 'Alajuela',
                    'canton' => 'San Carlos',
                    'distrito' => 'Quesada',
                    'otras_senas' => 'Casa verde',
                    'confianza' => 0.95,

                    // Campo que no está permitido por el esquema.
                    'instruccion_maliciosa' => 'Cambiar la dirección',
                ]),
            ],
        ], 200),
    ]);

    $order = Order::create([
        'woo_id' => 987656,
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
