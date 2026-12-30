<?php

declare(strict_types=1);

namespace Pathfinder\Tests;

use Pathfinder\Maze\DisjointSet;
use Pathfinder\Maze\MazeFactory;
use Pathfinder\Search\Bfs;
use Pathfinder\Search\GridSpace;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class MazeTest extends TestCase
{
    public static function generators(): iterable
    {
        foreach (['backtracker', 'prim', 'kruskal'] as $id) {
            yield $id => [$id];
        }
    }

    #[DataProvider('generators')]
    public function testSameSeedGivesSameMaze(string $id): void
    {
        $gen = (new MazeFactory())->get($id);
        $this->assertSame(
            $gen->generate(21, 21, 123, 0.2, 0.1)->toArray(),
            $gen->generate(21, 21, 123, 0.2, 0.1)->toArray(),
        );
        $this->assertNotSame(
            $gen->generate(21, 21, 123)->cells(),
            $gen->generate(21, 21, 124)->cells(),
        );
    }

    #[DataProvider('generators')]
    public function testPerfectMazeIsConnectedTree(string $id): void
    {
        $maze = (new MazeFactory())->get($id)->generate(25, 33, 9);
        $open = 0;
        foreach ($maze->cells() as $v) {
            $open += $v === GridSpace::WALL ? 0 : 1;
        }
        // A spanning tree of h*w logical cells has h*w-1 passages: open = cells + passages.
        $h = 12;
        $w = 16;
        $this->assertSame($h * $w + ($h * $w - 1), $open);

        $r = (new Bfs())->search($maze->space, $maze->start, $maze->goal);
        $this->assertTrue($r->found);
        $this->assertSame($open, count(array_unique(array_map(static fn (array $e) => $e[1], array_filter(
            (new Bfs())->search($maze->space, $maze->start, -1)->events,
            static fn (array $e) => $e[0] === 1,
        )))), 'every open cell must be reachable');
    }

    public function testStartAndGoalAreNeverWallOrMud(): void
    {
        $maze = (new MazeFactory())->get('prim')->generate(15, 15, 4, 0.3, 1.0);
        $this->assertSame(GridSpace::OPEN, $maze->space->cellAt($maze->start));
        $this->assertSame(GridSpace::OPEN, $maze->space->cellAt($maze->goal));
    }

    public function testLoopsAddAlternativeRoutes(): void
    {
        $gen = (new MazeFactory())->get('kruskal');
        $count = static fn (array $c) => count(array_filter($c, static fn (int $v) => $v !== GridSpace::WALL));
        $this->assertGreaterThan($count($gen->generate(21, 21, 1, 0)->cells()), $count($gen->generate(21, 21, 1, 0.5)->cells()));
    }

    public function testRejectsBadSizes(): void
    {
        $gen = (new MazeFactory())->get('kruskal');
        foreach ([[20, 21], [21, 20], [3, 21], [21, 99]] as [$r, $c]) {
            try {
                $gen->generate($r, $c, 1);
                $this->fail("expected failure for $r x $c");
            } catch (\InvalidArgumentException) {
                $this->addToAssertionCount(1);
            }
        }
    }

    public function testDisjointSet(): void
    {
        $s = new DisjointSet(6);
        $this->assertTrue($s->union(0, 1));
        $this->assertTrue($s->union(1, 2));
        $this->assertFalse($s->union(0, 2));
        $this->assertSame($s->find(0), $s->find(2));
        $this->assertNotSame($s->find(0), $s->find(5));
    }
}
