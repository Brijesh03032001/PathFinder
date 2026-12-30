<?php

declare(strict_types=1);

namespace Pathfinder\Search;

use SplQueue;

/** Breadth-first search. FIFO queue. Fewest steps, ignores terrain cost. */
final class Bfs implements Algorithm
{
    public function id(): string
    {
        return 'bfs';
    }

    public function search(SearchSpace $space, int $start, int $goal): SearchResult
    {
        $trace = new Trace($space, $this->id());
        $parents = [$start => -1];
        $queue = new SplQueue();
        $queue->enqueue($start);
        $trace->discovered($start);
        $found = false;

        while (!$queue->isEmpty()) {
            $trace->frontierSize(count($queue));
            $node = $queue->dequeue();
            $trace->visited($node);
            if ($node === $goal) {
                $found = true;
                break;
            }
            foreach ($space->neighbors($node) as [$next]) {
                if (!isset($parents[$next])) {
                    $parents[$next] = $node;
                    $queue->enqueue($next);
                    $trace->discovered($next, $node);
                }
            }
        }

        return $trace->finish($parents, $goal, $found);
    }
}
