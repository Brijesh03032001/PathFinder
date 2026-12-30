<?php

declare(strict_types=1);

namespace Pathfinder\Search;

use SplPriorityQueue;

/**
 * Shared engine for the priority-queue algorithms. Subclasses only decide how a node is ranked:
 *   Dijkstra  f = g          (cost so far)
 *   A*        f = g + h      (cost so far + estimate to goal)
 *   Greedy    f = h          (estimate only)
 */
abstract class BestFirst implements Algorithm
{
    /** Lower is explored first. */
    abstract protected function priority(float $g, float $h): float;

    /** Whether a cheaper route to an already discovered node replaces its parent. */
    protected function relaxes(): bool
    {
        return true;
    }

    public function search(SearchSpace $space, int $start, int $goal): SearchResult
    {
        $trace = new Trace($space, $this->id());
        $best = [$start => 0.0];
        $parents = [$start => -1];
        $closed = [];

        // SplPriorityQueue is a max-heap, so negate. The sequence number breaks ties
        // first-in-first-out, which makes every run deterministic.
        $queue = new SplPriorityQueue();
        $seq = 0;
        $queue->insert([$start, 0.0], [-$this->priority(0.0, $space->heuristic($start, $goal)), -$seq++]);
        $trace->discovered($start);
        $found = false;

        while (!$queue->isEmpty()) {
            $trace->frontierSize(count($queue));
            [$node, $g] = $queue->extract();
            if (isset($closed[$node]) || $g > $best[$node]) {
                continue;
            }
            $closed[$node] = true;
            $trace->visited($node);
            if ($node === $goal) {
                $found = true;
                break;
            }
            foreach ($space->neighbors($node) as [$next, $cost]) {
                if (isset($closed[$next])) {
                    continue;
                }
                $ng = $g + $cost;
                $known = isset($best[$next]);
                if ($known && (!$this->relaxes() || $ng >= $best[$next])) {
                    continue;
                }
                $best[$next] = $ng;
                $parents[$next] = $node;
                $f = $this->priority($ng, $space->heuristic($next, $goal));
                $queue->insert([$next, $ng], [-$f, -$seq++]);
                $trace->discovered($next, $node);
            }
        }

        return $trace->finish($parents, $goal, $found);
    }
}
