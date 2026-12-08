<?php

use Src\IntegrationLog\Infrastructure\Persistence\Models\IntegrationLog;
use Src\Legacy\Application\Contracts\LegacyInventory;
use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Legacy\Domain\Exceptions\LegacyUnavailable;
use Src\Legacy\Infrastructure\Soap\SoapClientFactory;
use Src\Legacy\Infrastructure\Soap\SoapLegacyInventory;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

/**
 * A SoapClient that never touches the network: it answers ListarInventario
 * with $answer, or throws it when it is an exception (for example a SoapFault).
 */
function fakeLegacyClient(mixed $answer, string $headers = 'HTTP/1.1 200 OK'): SoapClient
{
    return new class($answer, $headers) extends SoapClient
    {
        public ?int $timeout = null;

        public function __construct(private mixed $answer, private string $headers)
        {
            // Non-WSDL mode: no file to download, nothing to connect to.
            parent::__construct(null, ['location' => 'http://heredado.test', 'uri' => 'urn:test']);
        }

        public function __call(string $name, array $args): mixed
        {
            if ($this->answer instanceof Throwable) {
                throw $this->answer;
            }

            return $this->answer;
        }

        public function __getLastResponseHeaders(): ?string
        {
            return $this->headers;
        }
    };
}

function useLegacyClient(SoapClient $client): void
{
    app()->instance(SoapClientFactory::class, new class($client) extends SoapClientFactory
    {
        public function __construct(private SoapClient $client) {}

        public function make(string $wsdl, int $timeout): SoapClient
        {
            $this->client->timeout = $timeout;

            return $this->client;
        }
    });
}

function legacyRow(string $code, int $stock = 5): object
{
    return (object) ['codigo' => $code, 'descripcion' => 'COCORI', 'categoria' => 'AUT-CR', 'existencias' => $stock, 'bodega' => 'CENTRAL'];
}

beforeEach(fn () => config(['legacy.wsdl' => 'http://heredado.test/index.php?wsdl', 'legacy.timeout' => 10]));

it('is bound to the SOAP adapter', function () {
    expect(app(LegacyInventory::class))->toBeInstanceOf(SoapLegacyInventory::class);
});

it('maps every item of ListarInventario and logs the call as heredado', function () {
    useLegacyClient(fakeLegacyClient((object) ['articulo' => [legacyRow('LIB-00010', 30), legacyRow('INV-0101', 19)]]));

    $items = app(LegacyInventory::class)->listInventory();

    expect($items)->toHaveCount(2)
        ->and($items[0])->toEqual(new LegacyItem('LIB-00010', 'COCORI', 'AUT-CR', 30, 'CENTRAL'))
        ->and($items[1]->code)->toBe('INV-0101');

    $log = IntegrationLog::sole();
    expect($log->system->contract())->toBe('heredado')
        ->and($log->direction->contract())->toBe('saliente')
        ->and($log->operation)->toBe('list_inventory')
        ->and($log->status->contract())->toBe('exito')
        ->and($log->http_code)->toBe(200);
});

it('accepts an inventory with a single item or with none', function (object $answer, int $count) {
    useLegacyClient(fakeLegacyClient($answer));

    expect(app(LegacyInventory::class)->listInventory())->toHaveCount($count);
})->with([
    'one item comes as an object' => [(object) ['articulo' => legacyRow('LIB-00003')], 1],
    'empty inventory' => [new stdClass, 0],
]);

it('turns a SOAP Fault into LegacyUnavailable and logs the failure without crashing', function () {
    useLegacyClient(fakeLegacyClient(new SoapFault('Server', 'The inventory could not be read.'), 'HTTP/1.1 500 Internal Server Error'));

    expect(fn () => app(LegacyInventory::class)->listInventory())
        ->toThrow(LegacyUnavailable::class);

    $log = IntegrationLog::sole();
    expect($log->system->contract())->toBe('heredado')
        ->and($log->status->contract())->toBe('fallo')
        ->and($log->http_code)->toBe(500)
        ->and($log->error)->toBe(SoapFault::class);
});

it('waits at most the configured 10 seconds', function () {
    $client = fakeLegacyClient(new stdClass);
    useLegacyClient($client);

    app(LegacyInventory::class)->listInventory();

    expect($client->timeout)->toBe(10);
});
