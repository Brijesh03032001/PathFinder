<?php

declare(strict_types=1);

namespace Pathfinder\Maze;

use Pathfinder\Search\GridSpace;
use Random\Engine\Mt19937;
use Random\Randomizer;

/**
 * Builds a maze on a (2h+1) x (2w+1) grid. Logical cells sit on odd coordinates,
 * the cell between two neighbours is the wall that gets carved to join them.
 * The same seed always produces the same maze.
 */
abstract class MazeGenerator
{
    public const MIN_SIZE = 5;
    public const MAX_SIZE = 81;

    abstract public function id(): string;

    /**
     * Returns the passages of a spanning tree over the logical cells.
     * Cell index = y * $w + x.
     *
     * @return list<array{0:int,1:int}>
     */
    abstract protected function passages(int $h, int $w, Randomizer $rng): array;

    public function generate(int $rows, int $cols, int $seed, float $loops = 0.0, float $mud = 0.0): Maze
    {
        if ($rows < self::MIN_SIZE || $cols < self::MIN_SIZE || $rows > self::MAX_SIZE || $cols > self::MAX_SIZE) {
            throw new \InvalidArgumentException(sprintf('rows and cols must be between %d and %d', self::MIN_SIZE, self::MAX_SIZE));
        }
        if ($rows % 2 === 0 || $cols % 2 === 0) {
            throw new \InvalidArgumentException('rows and cols must be odd');
        }
        if ($loops < 0 || $loops > 1 || $mud < 0 || $mud > 1) {
            throw new \InvalidArgumentException('loops and mud must be between 0 and 1');
        }

        $rng = new Randomizer(new Mt19937($seed));
        $h = intdiv($rows - 1, 2);
        $w = intdiv($cols - 1, 2);
        $cells = array_fill(0, $rows * $cols, GridSpace::WALL);

        foreach ($this->passages($h, $w, $rng) as [$a, $b]) {
            [$ay, $ax] = [intdiv($a, $w), $a % $w];
            [$by, $bx] = [intdiv($b, $w), $b % $w];
            $cells[(2 * $ay + 1) * $cols + 2 * $ax + 1] = GridSpace::OPEN;
            $cells[(2 * $by + 1) * $cols + 2 * $bx + 1] = GridSpace::OPEN;
            $cells[($ay + $by + 1) * $cols + $ax + $bx + 1] = GridSpace::OPEN;
        }
        // A 1x1 logical maze has no passages; make sure the single cell is open.
        $cells[$cols + 1] = GridSpace::OPEN;

        if ($loops > 0) {
            $this->punchLoops($cells, $rows, $cols, $loops, $rng);
        }

        $start = $cols + 1;
        $goal = ($rows - 2) * $cols + ($cols - 2);

        if ($mud > 0) {
            $threshold = (int) round($mud * 1000);
            foreach ($cells as $n => $value) {
                if ($value === GridSpace::OPEN && $n !== $start && $n !== $goal && $rng->getInt(0, 999) < $threshold) {
                    $cells[$n] = GridSpace::MUD;
                }
            }
        }

        return new Maze(new GridSpace($cells, $rows, $cols), $start, $goal, $seed, $this->id());
    }

    /**
     * A tree maze has exactly one route, so every algorithm finds the same path.
     * Removing some walls creates alternatives, which is where the algorithms differ.
     *
     * @param array<int,int> $cells
     */
    private function punchLoops(array &$cells, int $rows, int $cols, float $fraction, Randomizer $rng): void
    {
        $candidates = [];
        for ($r = 1; $r < $rows - 1; $r++) {
            for ($c = 1; $c < $cols - 1; $c++) {
                $n = $r * $cols + $c;
                if ($cells[$n] !== GridSpace::WALL || ($r % 2) === ($c % 2)) {
                    continue;
                }
                $horizontal = $r % 2 === 1;
                $a = $horizontal ? $n - 1 : $n - $cols;
                $b = $horizontal ? $n + 1 : $n + $cols;
                if ($cells[$a] !== GridSpace::WALL && $cells[$b] !== GridSpace::WALL) {
                    $candidates[] = $n;
                }
            }
        }
        $candidates = $rng->shuffleArray($candidates);
        $take = (int) floor(count($candidates) * $fraction);
        for ($i = 0; $i < $take; $i++) {
            $cells[$candidates[$i]] = GridSpace::OPEN;
        }
    }

    /**
     * @return list<int> logical neighbours of a cell
     */
    protected function logicalNeighbors(int $cell, int $h, int $w): array
    {
        $y = intdiv($cell, $w);
        $x = $cell % $w;
        $out = [];
        if ($y > 0) {
            $out[] = $cell - $w;
        }
        if ($x < $w - 1) {
            $out[] = $cell + 1;
        }
        if ($y < $h - 1) {
            $out[] = $cell + $w;
        }
        if ($x > 0) {
            $out[] = $cell - 1;
        }

        return $out;
    }
}
