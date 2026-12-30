<?php

declare(strict_types=1);

namespace Pathfinder\Map;

use Pathfinder\Search\SearchSpace;

/**
 * Weighted undirected graph of cities. Heuristic is the great-circle distance,
 * which never exceeds the road distance, so A* stays optimal.
 */
final class GraphSpace implements SearchSpace
{
    /** @var array<int,array<int,float>> node => [neighbour => miles] */
    private array $adjacency = [];

    /**
     * @param list<City> $cities index in this list is the node id
     * @param list<array{0:int,1:int}> $roads
     * @param array<int,true> $blocked closed cities, never entered
     */
    public function __construct(
        private readonly array $cities,
        array $roads,
        private readonly array $blocked = [],
    ) {
        foreach ($roads as [$a, $b]) {
            $miles = UsaMap::roadMiles($cities[$a], $cities[$b]);
            $this->adjacency[$a][$b] = $miles;
            $this->adjacency[$b][$a] = $miles;
        }
    }

    public function size(): int
    {
        return count($this->cities);
    }

    public function neighbors(int $node): iterable
    {
        foreach ($this->adjacency[$node] ?? [] as $next => $miles) {
            if (!isset($this->blocked[$next])) {
                yield [$next, $miles];
            }
        }
    }

    public function edgeCost(int $from, int $to): float
    {
        return $this->adjacency[$from][$to] ?? throw new \LogicException("No road $from-$to");
    }

    public function heuristic(int $node, int $goal): float
    {
        return UsaMap::greatCircleMiles($this->cities[$node], $this->cities[$goal]);
    }

    public function isBlocked(int $node): bool
    {
        return isset($this->blocked[$node]);
    }
}
