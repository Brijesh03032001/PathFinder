<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/** Records what an algorithm does so the browser can replay it step by step. */
final class Trace
{
    /** @var list<array<int,int>> */
    private array $events = [];
    private int $visited = 0;
    private int $maxFrontier = 0;
    private readonly int|float $startedAt;

    public function __construct(
        private readonly SearchSpace $space,
        private readonly string $algorithm,
    ) {
        $this->startedAt = hrtime(true);
    }

    public function discovered(int $node, int $from = -1): void
    {
        $this->events[] = [0, $node, $from];
    }

    public function visited(int $node): void
    {
        $this->events[] = [1, $node];
        $this->visited++;
    }

    public function frontierSize(int $size): void
    {
        if ($size > $this->maxFrontier) {
            $this->maxFrontier = $size;
        }
    }

    /** @param array<int,int> $parents child => parent, start maps to -1 */
    public function finish(array $parents, int $goal, bool $found): SearchResult
    {
        $path = [];
        $cost = 0.0;
        if ($found) {
            for ($n = $goal; $n !== -1; $n = $parents[$n]) {
                $path[] = $n;
            }
            $path = array_reverse($path);
            for ($i = 1, $len = count($path); $i < $len; $i++) {
                $cost += $this->space->edgeCost($path[$i - 1], $path[$i]);
            }
        }

        return new SearchResult(
            $this->algorithm,
            $found,
            $path,
            $cost,
            $this->visited,
            $this->maxFrontier,
            (hrtime(true) - $this->startedAt) / 1e6,
            $this->events,
        );
    }
}
