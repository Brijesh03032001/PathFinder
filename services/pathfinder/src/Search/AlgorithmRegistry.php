<?php

declare(strict_types=1);

namespace Pathfinder\Search;

final class AlgorithmRegistry
{
    /** @var array<string,Algorithm> */
    private array $algorithms = [];

    public function __construct()
    {
        foreach ([new Bfs(), new Dfs(), new Dijkstra(), new AStar(), new Greedy()] as $algorithm) {
            $this->algorithms[$algorithm->id()] = $algorithm;
        }
    }

    public function get(string $id): Algorithm
    {
        return $this->algorithms[$id]
            ?? throw new \InvalidArgumentException("Unknown algorithm '$id'");
    }

    /** @return list<string> */
    public function ids(): array
    {
        return array_keys($this->algorithms);
    }
}
