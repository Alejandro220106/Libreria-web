<?php

namespace Src\Reconciliation\Infrastructure\Store;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Support\Facades\Http;
use Src\Catalog\Infrastructure\Persistence\Models\Product;
use Src\IntegrationLog\Application\Contracts\IntegrationLogger;
use Src\IntegrationLog\Domain\Enums\LogDirection;
use Src\IntegrationLog\Domain\Enums\LogStatus;
use Src\IntegrationLog\Domain\Enums\LogSystem;
use Src\Reconciliation\Application\Contracts\StoreStock;
use Src\Shared\Infrastructure\Http\Clients\RetryDelay;
use Throwable;

/** Stock through the WooCommerce REST API; the engine's copy is updated too. */
class WooCommerceStock implements StoreStock
{
    public function __construct(private readonly IntegrationLogger $logger) {}

    public function get(int $productId): int
    {
        return (int) $this->call('get', $productId, [], 'get_product_stock');
    }

    public function set(int $productId, int $quantity): void
    {
        $this->call('put', $productId, ['manage_stock' => true, 'stock_quantity' => $quantity], 'put_product_stock');

        Product::where('woo_id', $productId)->update(['stock' => $quantity]);
    }

    /** @param  array<string, mixed>  $body */
    private function call(string $method, int $productId, array $body, string $operation): mixed
    {
        $url = rtrim((string) config('store.url'), '/').'/wp-json/wc/v3/products/'.$productId;
        $started = microtime(true);

        try {
            // Setting an absolute quantity is safe to repeat.
            $request = Http::withBasicAuth((string) config('store.key'), (string) config('store.secret'))
                ->acceptJson()
                ->withOptions(['verify' => (bool) config('store.verify_ssl')])
                ->timeout((int) config('store.timeout'))
                ->retry(
                    (int) config('store.tries'),
                    fn (int $attempt, Throwable $e): int => RetryDelay::milliseconds($attempt, $e, (int) config('store.backoff_ms')),
                    when: fn (Throwable $e): bool => $e instanceof ConnectionException
                        || ($e instanceof RequestException && ($e->response->serverError() || $e->response->status() === 429)),
                );
            $response = ($method === 'put' ? $request->put($url, $body) : $request->get($url))->throw();
        } catch (Throwable $e) {
            $this->log($operation, $started, $e instanceof RequestException ? $e->response->status() : null, $productId, $e);

            throw $e;
        }

        $this->log($operation, $started, $response->status(), $productId);

        return $response->json('stock_quantity');
    }

    private function log(string $operation, float $started, ?int $httpCode, int $productId, ?Throwable $error = null): void
    {
        $this->logger->record(
            direction: LogDirection::Outgoing,
            system: LogSystem::Store,
            operation: $operation,
            status: $error === null ? LogStatus::Success : LogStatus::Failure,
            httpCode: $httpCode,
            durationMs: (int) round((microtime(true) - $started) * 1000),
            correlationId: (string) $productId,
            error: $error === null ? null : $error::class,
        );
    }
}
