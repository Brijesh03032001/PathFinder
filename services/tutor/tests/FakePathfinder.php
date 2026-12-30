<?php

declare(strict_types=1);

namespace Tutor\Tests;

use Tutor\Upstream\Pathfinder;

final class FakePathfinder implements Pathfinder
{
    public function algorithms(): array
    {
        return [
            ['id' => 'bfs', 'name' => 'Breadth-First Search', 'dataStructure' => 'Queue (SplQueue)', 'optimal' => 'fewest steps only', 'time' => 'O(V + E)', 'space' => 'O(V)', 'summary' => 'Explores in rings.'],
            ['id' => 'astar', 'name' => 'A* Search', 'dataStructure' => 'Priority queue (SplPriorityQueue)', 'optimal' => 'yes', 'time' => 'O(E)', 'space' => 'O(V)', 'summary' => 'Dijkstra plus heuristic.'],
        ];
    }

    public function cities(): array
    {
        return [
            ['id' => 'sea', 'name' => 'Seattle', 'state' => 'WA', 'lat' => 47.6, 'lon' => -122.3],
            ['id' => 'pdx', 'name' => 'Portland', 'state' => 'OR', 'lat' => 45.5, 'lon' => -122.7],
            ['id' => 'sac', 'name' => 'Sacramento', 'state' => 'CA', 'lat' => 38.6, 'lon' => -121.5],
            ['id' => 'nyc', 'name' => 'New York', 'state' => 'NY', 'lat' => 40.7, 'lon' => -74.0],
            ['id' => 'ric', 'name' => 'Richmond', 'state' => 'VA', 'lat' => 37.5, 'lon' => -77.4],
            ['id' => 'rdu', 'name' => 'Raleigh', 'state' => 'NC', 'lat' => 35.8, 'lon' => -78.6],
        ];
    }

    public function route(string $from, string $to, array $algorithms, array $blocked = []): array
    {
        $out = [];
        foreach ($algorithms as $i => $algo) {
            $out[] = [
                'algorithm' => $algo, 'found' => true, 'cost' => 1000.0 + $i, 'miles' => 1000.0 + $i, 'driveHours' => 16.1,
                'pathLength' => 2, 'visited' => 10 + 5 * $i, 'pathIds' => [$from, 'pdx', $to],
            ];
        }

        return $out;
    }
}
