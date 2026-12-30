<?php

declare(strict_types=1);

namespace Tutor\Upstream;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;
use Tutor\Store\StateStore;

final class HttpPathfinder implements Pathfinder
{
    public function __construct(
        private readonly ClientInterface $http,
        private readonly string $baseUrl,
        private readonly StateStore $cache,
    ) {
    }

    public function algorithms(): array
    {
        /** @var list<array<string,mixed>> */
        return $this->cached('algorithms', '/v1/algorithms', 'algorithms');
    }

    public function cities(): array
    {
        /** @var list<array<string,mixed>> */
        return $this->cached('cities', '/v1/map', 'cities');
    }

    public function route(string $from, string $to, array $algorithms, array $blocked = []): array
    {
        $data = $this->request('POST', '/v1/map/route', [
            'from' => $from,
            'to' => $to,
            'algorithms' => $algorithms,
            'blocked' => $blocked,
            'trace' => false,
        ]);

        /** @var list<array<string,mixed>> */
        return $data['results'] ?? [];
    }

    /** @return list<array<string,mixed>>|array<string,mixed> */
    private function cached(string $key, string $path, string $field): array
    {
        $hit = $this->cache->get("pf:$key");
        if ($hit !== null) {
            return json_decode($hit, true, 512, JSON_THROW_ON_ERROR);
        }
        $value = $this->request('GET', $path)[$field] ?? [];
        $this->cache->set("pf:$key", json_encode($value, JSON_THROW_ON_ERROR), 3600);

        return $value;
    }

    /**
     * @param array<string,mixed>|null $json
     * @return array<string,mixed>
     */
    private function request(string $method, string $path, ?array $json = null): array
    {
        try {
            $options = ['timeout' => 8, 'connect_timeout' => 3, 'http_errors' => false];
            if ($json !== null) {
                $options['json'] = $json;
            }
            $res = $this->http->request($method, $this->baseUrl . $path, $options);
            $data = json_decode((string) $res->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (GuzzleException | \JsonException $e) {
            throw new PathfinderUnavailable('pathfinder service unreachable', 0, $e);
        }
        if ($res->getStatusCode() >= 400 || !is_array($data)) {
            throw new PathfinderUnavailable(is_array($data) && isset($data['error']) ? (string) $data['error'] : 'pathfinder error');
        }

        return $data;
    }
}
