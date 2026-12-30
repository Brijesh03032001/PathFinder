<?php

declare(strict_types=1);

namespace Pathfinder\Maze;

use Pathfinder\Search\GridSpace;

final readonly class Maze
{
    public function __construct(
        public GridSpace $space,
        public int $start,
        public int $goal,
        public int $seed,
        public string $generator,
    ) {
    }

    /** @return list<int> */
    public function cells(): array
    {
        $cells = [];
        for ($n = 0, $size = $this->space->size(); $n < $size; $n++) {
            $cells[] = $this->space->cellAt($n);
        }

        return $cells;
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return [
            'rows' => $this->space->rows,
            'cols' => $this->space->cols,
            'cells' => $this->cells(),
            'start' => $this->start,
            'goal' => $this->goal,
            'seed' => $this->seed,
            'generator' => $this->generator,
        ];
    }
}
