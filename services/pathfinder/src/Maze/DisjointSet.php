<?php

declare(strict_types=1);

namespace Pathfinder\Maze;

/** Union-Find with path compression and union by rank. Powers Kruskal's maze generator. */
final class DisjointSet
{
    /** @var array<int,int> */
    private array $parent;
    /** @var array<int,int> */
    private array $rank;

    public function __construct(int $size)
    {
        $this->parent = range(0, max(0, $size - 1));
        $this->rank = array_fill(0, $size, 0);
    }

    public function find(int $x): int
    {
        while ($this->parent[$x] !== $x) {
            $this->parent[$x] = $this->parent[$this->parent[$x]];
            $x = $this->parent[$x];
        }

        return $x;
    }

    /** @return bool true when the two sets were different and are now merged */
    public function union(int $a, int $b): bool
    {
        $a = $this->find($a);
        $b = $this->find($b);
        if ($a === $b) {
            return false;
        }
        if ($this->rank[$a] < $this->rank[$b]) {
            [$a, $b] = [$b, $a];
        }
        $this->parent[$b] = $a;
        if ($this->rank[$a] === $this->rank[$b]) {
            $this->rank[$a]++;
        }

        return true;
    }
}
