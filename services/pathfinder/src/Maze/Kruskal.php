<?php

declare(strict_types=1);

namespace Pathfinder\Maze;

use Random\Randomizer;

/** Randomised Kruskal. Shuffle every wall, knock it down if it joins two separate regions (Union-Find). */
final class Kruskal extends MazeGenerator
{
    public function id(): string
    {
        return 'kruskal';
    }

    protected function passages(int $h, int $w, Randomizer $rng): array
    {
        $edges = [];
        for ($cell = 0, $count = $h * $w; $cell < $count; $cell++) {
            if ($cell % $w < $w - 1) {
                $edges[] = [$cell, $cell + 1];
            }
            if (intdiv($cell, $w) < $h - 1) {
                $edges[] = [$cell, $cell + $w];
            }
        }

        $sets = new DisjointSet($h * $w);
        $passages = [];
        foreach ($rng->shuffleArray($edges) as [$a, $b]) {
            if ($sets->union($a, $b)) {
                $passages[] = [$a, $b];
            }
        }

        return $passages;
    }
}
