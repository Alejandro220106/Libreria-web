
<?php

use App\Application\Orders\NormalizeOrderAddress;
use App\Application\Orders\StoreOrder;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Http;
use Tests\Support\RefreshDatabaseAsOwner;
use Tests\TestCase;
uses(TestCase::class, RefreshDatabaseAsOwner::class);

it('sends only the shipping address to the AI provider', function () {

    Http::preventStrayRequests();

    Http::fake([
        '*/api/chat' => Http::response([
            'message' => [
                'content' => json_encode([
                    'provincia' => 'Alajuela',
                    'canton' => 'San Carlos',
                    'distrito' => 'Quesada',
                    'otras_senas' => 'Casa verde',
                    'confianza' => 0.93,
                ]),
            ],
        ], 200),
    ]);

    $payload = [
        'id' => 987654,
        'status' => 'processing',
        'currency' => 'CRC',
        'total' => '16900.00',

        'billing' => [
            'first_name' => 'NOMBRE_FACTURACION_PRIVADO',
            'last_name' => 'APELLIDO_FACTURACION_PRIVADO',
            'email' => 'cliente.privado@example.test',
            'phone' => '8888-1111',
        ],

        'shipping' => [
            'first_name' => 'NOMBRE_ENVIO_PRIVADO',
            'last_name' => 'APELLIDO_ENVIO_PRIVADO',
            'address_1' => '100 metros norte de la iglesia',
            'address_2' => 'Casa verde',
            'city' => 'Quesada',
            'state' => 'Alajuela',
            'phone' => '8888-2222',
        ],

        'line_items' => [],
    ];

    $order = app(StoreOrder::class)->handle(
        $payload,
        CarbonImmutable::now()
    );

    app(NormalizeOrderAddress::class)->handle($order->id);

    Http::assertSent(function ($request) {

        $body = $request->body();

        $personalData = [
            'NOMBRE_FACTURACION_PRIVADO',
            'APELLIDO_FACTURACION_PRIVADO',
            'cliente.privado@example.test',
            '8888-1111',
            'NOMBRE_ENVIO_PRIVADO',
            'APELLIDO_ENVIO_PRIVADO',
            '8888-2222',
        ];

        foreach ($personalData as $value) {
            if (str_contains($body, $value)) {
                return false;
            }
        }

        return ($request['messages'][1]['content'] ?? null)
            === '100 metros norte de la iglesia, Casa verde, Quesada, Alajuela';
    });
});
