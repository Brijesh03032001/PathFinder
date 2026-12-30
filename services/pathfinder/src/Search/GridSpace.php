<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/**
 * Rectangular grid. Cell values: 0 = open, 1 = wall, 2 = mud (costs MUD_COST to enter).
 * Node id = row * cols + col. Movement is 4-directional.
 */
final class GridSpace implements SearchSpace
{
    public const OPEN = 0;
    public const WALL = 1;
    public const MUD = 2;
    public const MUD_COST = 5.0;

    /** @param array<int,int> $cells indexed 0..rows*cols-1 */
    public function __construct(
        private readonly array $cells,
        public readonly int $rows,
        public readonly int $cols,
    ) {
        if ($rows < 1 || $cols < 1 || count($cells) !== $rows * $cols) {
            throw new \InvalidArgumentException('cells must contain rows*cols entries');
        }
    }

    public function size(): int
    {
        return $this->rows * $this->cols;
    }

    public function node(int $row, int $col): int
    {
        return $row * $this->cols + $col;
    }

    public function neighbors(int $node): iterable
    {
        $row = intdiv($node, $this->cols);
        $col = $node % $this->cols;

        // Fixed order (up, right, down, left) keeps every run reproducible.
        if ($row > 0) {
            yield from $this->step($node - $this->cols);
        }
        if ($col < $this->cols - 1) {
            yield from $this->step($node + 1);
        }
        if ($row < $this->rows - 1) {
            yield from $this->step($node + $this->cols);
        }
        if ($col > 0) {
            yield from $this->step($node - 1);
        }
    }

    public function edgeCost(int $from, int $to): float
    {
        return $this->cells[$to] === self::MUD ? self::MUD_COST : 1.0;
    }

    public function heuristic(int $node, int $goal): float
    {
        // Manhattan distance: admissible because every step costs at least 1.
        return (float) (abs(intdiv($node, $this->cols) - intdiv($goal, $this->cols))
            + abs($node % $this->cols - $goal % $this->cols));
    }

    public function isBlocked(int $node): bool
    {
        return $this->cells[$node] === self::WALL;
    }

    public function cellAt(int $node): int
    {
        return $this->cells[$node];
    }

    /** @return iterable<array{0:int,1:float}> */
    private function step(int $to): iterable
    {
        if ($this->cells[$to] !== self::WALL) {
            yield [$to, $this->cells[$to] === self::MUD ? self::MUD_COST : 1.0];
        }
    }
}
