<?php

declare(strict_types=1);

namespace Pathfinder\Maze;

use Random\Randomizer;

/** Randomised Prim. Grows from one cell by picking random frontier edges. Many short dead ends. */
final class RandomizedPrim extends MazeGenerator
{
    public function id(): string
    {
        return 'prim';
    }

    protected function passages(int $h, int $w, Randomizer $rng): array
    {
        $inMaze = [0 => true];
        /** @var list<array{0:int,1:int}> $frontier */
        $frontier = [];
        foreach ($this->logicalNeighbors(0, $h, $w) as $n) {
            $frontier[] = [0, $n];
        }
        $passages = [];

        while ($frontier !== []) {
            $i = $rng->getInt(0, count($frontier) - 1);
            // Swap-remove keeps selection O(1).
            $edge = $frontier[$i];
            $frontier[$i] = $frontier[count($frontier) - 1];
            array_pop($frontier);

            [$from, $to] = $edge;
            if (isset($inMaze[$to])) {
                continue;
            }
            $inMaze[$to] = true;
            $passages[] = [$from, $to];
            foreach ($this->logicalNeighbors($to, $h, $w) as $n) {
                if (!isset($inMaze[$n])) {
                    $frontier[] = [$to, $n];
                }
            }
        }

        return $passages;
    }
}
