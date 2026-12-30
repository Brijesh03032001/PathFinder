<?php

declare(strict_types=1);

namespace Pathfinder\Search;

use SplStack;

/** Depth-first search. LIFO stack. Finds a path, usually not a short one. */
final class Dfs implements Algorithm
{
    public function id(): string
    {
        return 'dfs';
    }

    public function search(SearchSpace $space, int $start, int $goal): SearchResult
    {
        $trace = new Trace($space, $this->id());
        $parents = [];
        $closed = [];
        $stack = new SplStack();
        $stack->push([$start, -1]);
        $trace->discovered($start);
        $found = false;

        while (!$stack->isEmpty()) {
            $trace->frontierSize(count($stack));
            [$node, $from] = $stack->pop();
            if (isset($closed[$node])) {
                continue;
            }
            $closed[$node] = true;
            $parents[$node] = $from;
            $trace->visited($node);
            if ($node === $goal) {
                $found = true;
                break;
            }
            // Collect then push in reverse so the first neighbour is explored first.
            $next = [];
            foreach ($space->neighbors($node) as [$n]) {
                if (!isset($closed[$n])) {
                    $next[] = $n;
                }
            }
            foreach (array_reverse($next) as $n) {
                $stack->push([$n, $node]);
                $trace->discovered($n, $node);
            }
        }

        return $trace->finish($parents, $goal, $found);
    }
}
