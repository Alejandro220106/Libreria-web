<?php

use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Sleep;
use Src\Catalog\Application\Contracts\StoreClient;
use Src\Shared\Infrastructure\Http\Clients\RetryDelay;
use Tests\Support\RefreshDatabaseAsOwner;

uses(RefreshDatabaseAsOwner::class);

// Brief 4.3 (6): on a 429 the engine waits the Retry-After of the other side.

function failedWith(int $status, array $headers = []): RequestException
{
    return new RequestException(new Response(new GuzzleHttp\Psr7\Response($status, $headers)));
}

it('waits the Retry-After seconds of a 429', function () {
    expect(RetryDelay::milliseconds(1, failedWith(429, ['Retry-After' => '7']), 500))->toBe(7000);
});

it('reads a Retry-After given as an HTTP date', function () {
    Carbon::setTestNow(Carbon::parse('2026-12-08 12:00:00', 'UTC'));

    $delay = RetryDelay::milliseconds(1, failedWith(429, ['Retry-After' => 'Tue, 08 Dec 2026 12:00:20 GMT']), 500);

    expect($delay)->toBe(20000);
});

it('caps a very long Retry-After', function () {
    config()->set('api.outbound_max_retry_after_seconds', 60);

    expect(RetryDelay::milliseconds(1, failedWith(429, ['Retry-After' => '3600']), 500))->toBe(60000);
});

it('uses the growing backoff without Retry-After or on other errors', function () {
    expect(RetryDelay::milliseconds(2, failedWith(429), 500))->toBe(1000)
        ->and(RetryDelay::milliseconds(3, failedWith(503, ['Retry-After' => '9']), 500))->toBe(1500);
});

it('makes the store client sleep the Retry-After before trying again', function () {
    Sleep::fake();
    config(['store.url' => 'https://tienda.test', 'store.key' => 'ck', 'store.secret' => 'cs', 'store.backoff_ms' => 0]);

    Http::fake([
        'tienda.test/*' => Http::sequence()->push([], 429, ['Retry-After' => '3'])->push([], 200),
    ]);

    app(StoreClient::class)->get('products');

    Http::assertSentCount(2);
    Sleep::assertSlept(fn ($duration) => (int) $duration->totalMilliseconds === 3000, 1);
});
