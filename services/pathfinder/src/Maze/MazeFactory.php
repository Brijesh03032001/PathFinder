<?php

declare(strict_types=1);

namespace Pathfinder\Maze;

final class MazeFactory
{
    /** @var array<string,MazeGenerator> */
    private array $generators = [];

    public function __construct()
    {
        foreach ([new RecursiveBacktracker(), new RandomizedPrim(), new Kruskal()] as $g) {
            $this->generators[$g->id()] = $g;
        }
    }

    public function get(string $id): MazeGenerator
    {
        return $this->generators[$id]
            ?? throw new \InvalidArgumentException("Unknown maze generator '$id'");
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->generators);
    }
}
