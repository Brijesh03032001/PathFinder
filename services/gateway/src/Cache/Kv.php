<?php

declare(strict_types=1);

namespace Gateway\Cache;

/** Minimal key-value contract used for response caching and rate-limit counters. */
interface Kv
{
    public function get(string $key): ?string;

    public function set(string $key, string $value, int $ttlSeconds): void;

    /** Increments a counter, creating it with the given TTL on first use. Returns the new value. */
    public function increment(string $key, int $ttlSeconds): int;
}
