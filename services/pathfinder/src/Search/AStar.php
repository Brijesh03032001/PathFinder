<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/** A*. Dijkstra steered by a heuristic. Optimal when the heuristic never overestimates. */
final class AStar extends BestFirst
{
    public function id(): string
    {
        return 'astar';
    }

    protected function priority(float $g, float $h): float
    {
        return $g + $h;
    }
}
