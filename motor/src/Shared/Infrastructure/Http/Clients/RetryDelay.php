<?php

namespace Src\Shared\Infrastructure\Http\Clients;

use Carbon\CarbonImmutable;
use Illuminate\Http\Client\RequestException;
use Throwable;

/**
 * How long to wait before the next attempt of an outgoing call (brief 4.3, point 6).
 *
 * When the store, the connector provider or the AI model answers 429 with Retry-After,
 * the engine waits what they ask. Otherwise it uses the growing backoff: 1x, 2x, 3x the base.
 * The wait is capped so a bad header cannot block a job for hours.
 */
final class RetryDelay
{
    /**
     * @return int milliseconds, as Http::retry() expects
     */
    public static function milliseconds(int $attempt, Throwable $e, int $backoffMs): int
    {
        $retryAfter = self::retryAfterSeconds($e);

        if ($retryAfter !== null) {
            return min($retryAfter, (int) config('api.outbound_max_retry_after_seconds')) * 1000;
        }

        return $attempt * $backoffMs;
    }

    /**
     * Retry-After holds either seconds ("30") or an HTTP date. Only a 429 is considered.
     */
    public static function retryAfterSeconds(Throwable $e): ?int
    {
        if (! $e instanceof RequestException || $e->response->status() !== 429) {
            return null;
        }

        $header = trim((string) $e->response->header('Retry-After'));

        if ($header === '') {
            return null;
        }

        if (ctype_digit($header)) {
            return (int) $header;
        }

        try {
            return max(0, (int) CarbonImmutable::now()->diffInSeconds(CarbonImmutable::parse($header), false));
        } catch (Throwable) {
            return null; // unreadable header: fall back to the backoff
        }
    }
}
