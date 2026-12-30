<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/** Greedy best-first. Chases the heuristic only. Fast, but the path can be far from optimal. */
final class Greedy extends BestFirst
{
    public function id(): string
    {
        return 'greedy';
    }

    protected function priority(float $g, float $h): float
    {
        return $h;
    }

    protected function relaxes(): bool
    {
        return false;
    }
}
