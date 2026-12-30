<?php

declare(strict_types=1);

namespace Tutor\Store;

use Predis\ClientInterface;

final class RedisStore implements StateStore
{
    public function __construct(private readonly ClientInterface $redis, private readonly string $prefix = 'tutor:')
    {
    }

    public function get(string $key): ?string
    {
        $value = $this->redis->get($this->prefix . $key);

        return is_string($value) ? $value : null;
    }

    public function set(string $key, string $value, int $ttlSeconds): void
    {
        $this->redis->setex($this->prefix . $key, $ttlSeconds, $value);
    }

    public function delete(string $key): void
    {
        $this->redis->del([$this->prefix . $key]);
    }

    public function claim(string $key, int $ttlSeconds): bool
    {
        return $this->redis->set($this->prefix . $key, '1', 'EX', $ttlSeconds, 'NX') !== null;
    }
}
