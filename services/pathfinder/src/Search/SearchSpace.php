<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/**
 * Anything a path can be searched through: a grid, a road network, ...
 * Nodes are plain integers so algorithms stay independent of the domain.
 */
interface SearchSpace
{
    /** Number of nodes. Valid node ids are 0..size()-1. */
    public function size(): int;

    /**
     * Reachable neighbours of a node as [neighbour, cost] pairs.
     * Blocked nodes are never yielded.
     *
     * @return iterable<array{0:int,1:float}>
     */
    public function neighbors(int $node): iterable;

    /** Cost of moving directly from $from to the adjacent node $to. */
    public function edgeCost(int $from, int $to): float;

    /** Admissible, consistent estimate of the remaining cost. Never overestimates. */
    public function heuristic(int $node, int $goal): float;

    public function isBlocked(int $node): bool;
}
