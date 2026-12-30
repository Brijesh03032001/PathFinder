<?php

declare(strict_types=1);

namespace Pathfinder\Maze;

use Random\Randomizer;
use SplStack;

/** Randomised depth-first carving with an explicit stack. Long winding corridors. */
final class RecursiveBacktracker extends MazeGenerator
{
    public function id(): string
    {
        return 'backtracker';
    }

    protected function passages(int $h, int $w, Randomizer $rng): array
    {
        $visited = [0 => true];
        $stack = new SplStack();
        $stack->push(0);
        $passages = [];

        while (!$stack->isEmpty()) {
            $cell = $stack->top();
            $options = array_values(array_filter(
                $this->logicalNeighbors($cell, $h, $w),
                static fn (int $n) => !isset($visited[$n]),
            ));
            if ($options === []) {
                $stack->pop();
                continue;
            }
            $next = $options[$rng->getInt(0, count($options) - 1)];
            $visited[$next] = true;
            $passages[] = [$cell, $next];
            $stack->push($next);
        }

        return $passages;
    }
}
