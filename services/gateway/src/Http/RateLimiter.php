<?php

declare(strict_types=1);

namespace Gateway\Http;

use Gateway\Cache\Kv;

/** Fixed-window limiter. Cheap and good enough to keep an LLM budget and a small server safe. */
final class RateLimiter
{
    private const WINDOW = 60;

    public function __construct(private readonly Kv $kv, private readonly int $now = 0)
    {
    }

    /** @return array{allowed:bool,limit:int,remaining:int,retryAfter:int} */
    public function hit(string $bucket, string $client, int $limit): array
    {
        $now = $this->now > 0 ? $this->now : time();
        $window = intdiv($now, self::WINDOW);
        try {
            $count = $this->kv->increment("rl:$bucket:$client:$window", self::WINDOW + 5);
        } catch (\Throwable $e) {
            // If the counter store is down, serving requests beats rejecting everyone.
            error_log('[gateway] rate limiter unavailable: ' . $e::class);
            $count = 0;
        }

        return [
            'allowed' => $count <= $limit,
            'limit' => $limit,
            'remaining' => max(0, $limit - $count),
            'retryAfter' => ($window + 1) * self::WINDOW - $now,
        ];
    }
}
