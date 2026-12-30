<?php

declare(strict_types=1);

namespace Gateway\Http;

interface Backend
{
    /**
     * @param array<string,mixed>|null $json
     * @return array{0:int,1:array<mixed>} HTTP status and decoded JSON body
     * @throws BackendUnavailable
     */
    public function call(string $service, string $method, string $path, ?array $json = null): array;
}
