<?php

declare(strict_types=1);

namespace Tutor\Store;

/** Small key-value store with expiry. Holds chat history, quiz state, cached catalog and webhook dedupe keys. */
interface StateStore
{
    public function get(string $key): ?string;

    public function set(string $key, string $value, int $ttlSeconds): void;

    public function delete(string $key): void;

    /** Atomically claims a key. Returns false when it already existed. */
    public function claim(string $key, int $ttlSeconds): bool;
}
