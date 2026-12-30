<?php

declare(strict_types=1);

namespace Pathfinder\Tests;

use Pathfinder\Maze\MazeFactory;
use Pathfinder\Search\AlgorithmRegistry;
use Pathfinder\Search\GridSpace;
use Pathfinder\Search\SearchResult;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class SearchTest extends TestCase
{
    private AlgorithmRegistry $registry;

    protected function setUp(): void
    {
        $this->registry = new AlgorithmRegistry();
    }

    /** @return list<int> */
    private static function parse(string $ascii): array
    {
        $cells = [];
        foreach (str_split(str_replace("\n", '', trim($ascii))) as $ch) {
            $cells[] = match ($ch) {
                '#' => GridSpace::WALL,
                '~' => GridSpace::MUD,
                default => GridSpace::OPEN,
            };
        }

        return $cells;
    }

    private function assertValidPath(GridSpace $space, SearchResult $r, int $start, int $goal): void
    {
        $this->assertTrue($r->found);
        $this->assertSame($start, $r->path[0]);
        $this->assertSame($goal, $r->path[array_key_last($r->path)]);
        for ($i = 1; $i < count($r->path); $i++) {
            $neighbours = array_map(static fn (array $p) => $p[0], iterator_to_array($space->neighbors($r->path[$i - 1]), false));
            $this->assertContains($r->path[$i], $neighbours, 'path steps must be adjacent and not walls');
        }
    }

    public function testOptimalAlgorithmsAgreeOnMudCost(): void
    {
        // Straight route crosses mud (cost 5 each); a longer open detour is cheaper.
        $grid = new GridSpace(self::parse(
            "S.....\n" .
            ".####.\n" .
            ".~~~~.\n" .
            ".####.\n" .
            "......",
        ), 5, 6);
        $start = 0;
        $goal = $grid->node(4, 5);

        $dijkstra = $this->registry->get('dijkstra')->search($grid, $start, $goal);
        $astar = $this->registry->get('astar')->search($grid, $start, $goal);
        $bfs = $this->registry->get('bfs')->search($grid, $start, $goal);

        $this->assertEqualsWithDelta($dijkstra->cost, $astar->cost, 1e-9);
        $this->assertLessThanOrEqual($bfs->cost, $dijkstra->cost);
        $this->assertSame(9.0, $dijkstra->cost);
    }

    public function testBfsFindsFewestSteps(): void
    {
        $grid = new GridSpace(array_fill(0, 25, 0), 5, 5);
        $r = $this->registry->get('bfs')->search($grid, 0, 24);
        $this->assertSame(8, count($r->path) - 1);
    }

    public function testNoPathReportsNotFound(): void
    {
        $grid = new GridSpace(self::parse("..#..\n..#..\n..#.."), 3, 5);
        foreach ($this->registry->ids() as $id) {
            $r = $this->registry->get($id)->search($grid, 0, 4);
            $this->assertFalse($r->found, $id);
            $this->assertSame([], $r->path, $id);
        }
    }

    public function testStartEqualsGoal(): void
    {
        $grid = new GridSpace(array_fill(0, 9, 0), 3, 3);
        foreach ($this->registry->ids() as $id) {
            $r = $this->registry->get($id)->search($grid, 4, 4);
            $this->assertTrue($r->found, $id);
            $this->assertSame([4], $r->path, $id);
            $this->assertSame(0.0, $r->cost, $id);
        }
    }

    public static function seeds(): iterable
    {
        foreach ([1, 2, 3, 7, 42, 99, 2024, 31337] as $seed) {
            yield "seed $seed" => [$seed];
        }
    }

    #[DataProvider('seeds')]
    public function testAllAlgorithmsOnRandomMazes(int $seed): void
    {
        $maze = (new MazeFactory())->get('kruskal')->generate(21, 31, $seed, 0.15, 0.2);
        $costs = [];
        foreach ($this->registry->ids() as $id) {
            $r = $this->registry->get($id)->search($maze->space, $maze->start, $maze->goal);
            $this->assertValidPath($maze->space, $r, $maze->start, $maze->goal);
            $costs[$id] = $r->cost;
        }
        $this->assertEqualsWithDelta($costs['dijkstra'], $costs['astar'], 1e-9, 'A* must match Dijkstra');
        foreach ($costs as $id => $cost) {
            $this->assertGreaterThanOrEqual($costs['dijkstra'] - 1e-9, $cost, "$id cannot beat the optimum");
        }
    }

    public function testAStarExploresNoMoreThanDijkstra(): void
    {
        $maze = (new MazeFactory())->get('prim')->generate(41, 41, 5, 0.5, 0.0);
        $dij = $this->registry->get('dijkstra')->search($maze->space, $maze->start, $maze->goal);
        $ast = $this->registry->get('astar')->search($maze->space, $maze->start, $maze->goal);
        $this->assertLessThanOrEqual($dij->visited, $ast->visited);
    }

    public function testEventTraceIsConsistent(): void
    {
        $maze = (new MazeFactory())->get('backtracker')->generate(11, 11, 3);
        $r = $this->registry->get('astar')->search($maze->space, $maze->start, $maze->goal);
        $visitedEvents = count(array_filter($r->events, static fn (array $e) => $e[0] === 1));
        $this->assertSame($r->visited, $visitedEvents);
        $this->assertSame([0, $maze->start, -1], $r->events[0]);
    }
}
