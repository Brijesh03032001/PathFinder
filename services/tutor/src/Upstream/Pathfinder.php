<?php

declare(strict_types=1);

namespace Tutor\Upstream;

/** What the tutor needs from the pathfinder microservice. */
interface Pathfinder
{
    /** @return list<array<string,mixed>> */
    public function algorithms(): array;

    /** @return list<array<string,mixed>> cities as {id,name,state,lat,lon} */
    public function cities(): array;

    /**
     * @param list<string> $algorithms
     * @param list<string> $blocked
     * @return list<array<string,mixed>> one summary per algorithm
     * @throws PathfinderUnavailable
     */
    public function route(string $from, string $to, array $algorithms, array $blocked = []): array;
}
