<?php

declare(strict_types=1);

namespace Gateway\Cache;

use Predis\ClientInterface;

final class RedisKv implements Kv
{
    public function __construct(private readonly ClientInterface $redis, private readonly string $prefix = 'gw:')
    {
    }

    public function get(string $key): ?string
    {
        $v = $this->redis->get($this->prefix . $key);

        return is_string($v) ? $v : null;
    }

    public function set(string $key, string $value, int $ttlSeconds): void
    {
        $this->redis->setex($this->prefix . $key, $ttlSeconds, $value);
    }

    public function increment(string $key, int $ttlSeconds): int
    {
        $k = $this->prefix . $key;
        $n = (int) $this->redis->incr($k);
        if ($n === 1) {
            $this->redis->expire($k, $ttlSeconds);
        }

        return $n;
    }
}
