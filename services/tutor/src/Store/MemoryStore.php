<?php

declare(strict_types=1);

namespace Tutor\Store;

/** Per-process store for tests and for running without Redis. Not shared between requests under Apache. */
final class MemoryStore implements StateStore
{
    /** @var array<string,array{0:string,1:int}> */
    private array $data = [];

    public function get(string $key): ?string
    {
        if (!isset($this->data[$key])) {
            return null;
        }
        [$value, $expires] = $this->data[$key];
        if ($expires < time()) {
            unset($this->data[$key]);

            return null;
        }

        return $value;
    }

    public function set(string $key, string $value, int $ttlSeconds): void
    {
        $this->data[$key] = [$value, time() + $ttlSeconds];
    }

    public function delete(string $key): void
    {
        unset($this->data[$key]);
    }

    public function claim(string $key, int $ttlSeconds): bool
    {
        if ($this->get($key) !== null) {
            return false;
        }
        $this->set($key, '1', $ttlSeconds);

        return true;
    }
}
