<?php

declare(strict_types=1);

namespace Gateway\Tests;

use Gateway\Http\Backend;
use Gateway\Http\BackendUnavailable;

final class FakeBackend implements Backend
{
    /** @var list<string> */
    public array $calls = [];
    /** @var array<string,array{0:int,1:array<mixed>}> */
    public array $responses = [];
    public bool $down = false;

    public function call(string $service, string $method, string $path, ?array $json = null): array
    {
        $key = "$service $method $path";
        $this->calls[] = $key;
        if ($this->down) {
            throw new BackendUnavailable("$service is unavailable");
        }

        return $this->responses[$key] ?? [200, ['ok' => true, 'echo' => $json]];
    }
}
