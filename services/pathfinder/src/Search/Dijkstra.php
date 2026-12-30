<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/** Dijkstra. Always expands the cheapest known node. Optimal, explores in all directions. */
final class Dijkstra extends BestFirst
{
    public function id(): string
    {
        return 'dijkstra';
    }

    protected function priority(float $g, float $h): float
    {
        return $g;
    }
}
