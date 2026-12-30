<?php

declare(strict_types=1);

namespace Gateway\Cache;

final class MemoryKv implements Kv
{
    /** @var array<string,array{0:string,1:int}> */
    private array $data = [];

    public function get(string $key): ?string
    {
        if (!isset($this->data[$key]) || $this->data[$key][1] < time()) {
            unset($this->data[$key]);

            return null;
        }

        return $this->data[$key][0];
    }

    public function set(string $key, string $value, int $ttlSeconds): void
    {
        $this->data[$key] = [$value, time() + $ttlSeconds];
    }

    public function increment(string $key, int $ttlSeconds): int
    {
        $next = (int) ($this->get($key) ?? 0) + 1;
        $expires = $this->data[$key][1] ?? time() + $ttlSeconds;
        $this->data[$key] = [(string) $next, $expires];

        return $next;
    }
}
