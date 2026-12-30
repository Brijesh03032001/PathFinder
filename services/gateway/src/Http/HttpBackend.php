<?php

declare(strict_types=1);

namespace Gateway\Http;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\GuzzleException;

final class HttpBackend implements Backend
{
    /** @param array<string,string> $urls service name => base url */
    public function __construct(private readonly ClientInterface $http, private readonly array $urls)
    {
    }

    public function call(string $service, string $method, string $path, ?array $json = null): array
    {
        $base = $this->urls[$service] ?? throw new \LogicException("Unknown service $service");
        try {
            $options = ['http_errors' => false, 'timeout' => 25, 'connect_timeout' => 3];
            if ($json !== null) {
                $options['json'] = $json;
            }
            $res = $this->http->request($method, $base . $path, $options);
            $data = json_decode((string) $res->getBody(), true, 512, JSON_THROW_ON_ERROR);
        } catch (GuzzleException | \JsonException $e) {
            error_log("[gateway] $service unreachable: " . $e::class);
            throw new BackendUnavailable("$service is unavailable", 0, $e);
        }

        return [$res->getStatusCode(), is_array($data) ? $data : []];
    }
}
