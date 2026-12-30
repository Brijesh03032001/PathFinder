<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/**
 * Outcome of one search plus the full event trace the UI replays.
 *
 * Events: [0, node, from] = node discovered (pushed to the frontier) via `from` (-1 for the start),
 *         [1, node]       = node visited (removed from the frontier and expanded).
 */
final readonly class SearchResult
{
    /**
     * @param list<int> $path node ids from start to goal, empty when not found
     * @param list<array<int,int>> $events
     */
    public function __construct(
        public string $algorithm,
        public bool $found,
        public array $path,
        public float $cost,
        public int $visited,
        public int $maxFrontier,
        public float $durationMs,
        public array $events,
    ) {
    }

    /** @return array<string,mixed> */
    public function summary(): array
    {
        return [
            'algorithm' => $this->algorithm,
            'found' => $this->found,
            'cost' => round($this->cost, 2),
            'pathLength' => max(0, count($this->path) - 1),
            'visited' => $this->visited,
            'maxFrontier' => $this->maxFrontier,
            'durationMs' => round($this->durationMs, 3),
        ];
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return $this->summary() + ['path' => $this->path, 'events' => $this->events];
    }
}
