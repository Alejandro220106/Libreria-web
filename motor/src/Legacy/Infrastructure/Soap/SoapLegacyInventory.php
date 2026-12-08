<?php

namespace Src\Legacy\Infrastructure\Soap;

use SoapClient;
use Src\IntegrationLog\Application\Contracts\IntegrationLogger;
use Src\IntegrationLog\Domain\Enums\LogDirection;
use Src\IntegrationLog\Domain\Enums\LogStatus;
use Src\IntegrationLog\Domain\Enums\LogSystem;
use Src\Legacy\Application\Contracts\LegacyInventory;
use Src\Legacy\Domain\Entities\LegacyItem;
use Src\Legacy\Domain\Exceptions\LegacyUnavailable;
use Throwable;

/**
 * SOAP adapter for the legacy inventory (brief 4.1.6).
 *
 * - The call waits at most config('legacy.timeout') seconds (10 by default).
 * - A SOAP Fault or a network error never escapes as is: it is logged and
 *   turned into LegacyUnavailable, so the engine keeps running.
 * - Every call, good or bad, is recorded in the integration log as "heredado".
 */
class SoapLegacyInventory implements LegacyInventory
{
    private const OPERATION = 'list_inventory';

    public function __construct(
        private readonly IntegrationLogger $logger,
        private readonly SoapClientFactory $factory,
    ) {}

    public function listInventory(): array
    {
        $timeout = (int) config('legacy.timeout');
        $started = microtime(true);
        $client = null;

        // connection_timeout only covers connecting; this one also limits the wait for the answer.
        $previousTimeout = ini_set('default_socket_timeout', (string) $timeout);

        try {
            $client = $this->factory->make((string) config('legacy.wsdl'), $timeout);
            $response = $client->ListarInventario();
            $items = $this->toItems($response);
        } catch (Throwable $e) {
            $this->log($started, LogStatus::Failure, $this->httpCode($client) ?? 0, $e);

            throw new LegacyUnavailable('The legacy inventory is not available.', previous: $e);
        } finally {
            ini_set('default_socket_timeout', (string) $previousTimeout);
        }

        $this->log($started, LogStatus::Success, $this->httpCode($client) ?? 200);

        return $items;
    }

    /**
     * With document/literal, the answer is an object with an "articulo" property:
     * an array when there are several items, one object when there is one, and
     * missing when the inventory is empty.
     *
     * @return list<LegacyItem>
     */
    private function toItems(mixed $response): array
    {
        $raw = $response->articulo ?? [];
        $raw = is_array($raw) ? $raw : [$raw];

        return array_map(fn (object $item) => new LegacyItem(
            code: (string) $item->codigo,
            description: (string) $item->descripcion,
            category: (string) $item->categoria,
            stock: (int) $item->existencias,
            warehouse: (string) $item->bodega,
        ), array_values($raw));
    }

    /** HTTP status of the last response, read from its first header line. */
    private function httpCode(?SoapClient $client): ?int
    {
        $headers = $client?->__getLastResponseHeaders();

        return $headers !== null && preg_match('#^HTTP/\S+\s+(\d{3})#', $headers, $m) ? (int) $m[1] : null;
    }

    /** Never logs the WSDL address or the response body; only the class of the error. */
    private function log(float $started, LogStatus $status, int $httpCode, ?Throwable $error = null): void
    {
        $this->logger->record(
            direction: LogDirection::Outgoing,
            system: LogSystem::Legacy,
            operation: self::OPERATION,
            status: $status,
            httpCode: $httpCode,
            durationMs: (int) round((microtime(true) - $started) * 1000),
            error: $error === null ? null : $error::class,
        );
    }
}
