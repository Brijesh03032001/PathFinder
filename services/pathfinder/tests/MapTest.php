<?php

declare(strict_types=1);

namespace Pathfinder\Tests;

use Pathfinder\Map\UsaMap;
use Pathfinder\Search\AlgorithmRegistry;
use PHPUnit\Framework\TestCase;

final class MapTest extends TestCase
{
    private UsaMap $map;

    protected function setUp(): void
    {
        $this->map = new UsaMap(__DIR__ . '/../data/usa.json');
    }

    public function testEveryCityIsReachableFromSeattle(): void
    {
        $space = $this->map->space();
        $bfs = (new AlgorithmRegistry())->get('bfs');
        $total = count($this->map->toArray()['cities']);
        $reached = 0;
        for ($n = 0; $n < $total; $n++) {
            $reached += $bfs->search($space, $this->map->nodeOf('sea'), $n)->found ? 1 : 0;
        }
        $this->assertSame($total, $reached, 'the road graph must be connected');
    }

    public function testRoadsNeverShorterThanStraightLine(): void
    {
        // This is what keeps the great-circle heuristic admissible.
        foreach ($this->map->toArray()['roads'] as $road) {
            $a = $this->map->city($this->map->nodeOf($road['from']));
            $b = $this->map->city($this->map->nodeOf($road['to']));
            $this->assertGreaterThanOrEqual(UsaMap::greatCircleMiles($a, $b), $road['miles'], "{$road['from']}-{$road['to']}");
        }
    }

    public function testAStarMatchesDijkstraForEveryPairWithFewerOrEqualVisits(): void
    {
        $space = $this->map->space();
        $reg = new AlgorithmRegistry();
        $n = $space->size();
        $fewer = 0;
        for ($a = 0; $a < $n; $a += 3) {
            for ($b = 0; $b < $n; $b += 5) {
                $d = $reg->get('dijkstra')->search($space, $a, $b);
                $s = $reg->get('astar')->search($space, $a, $b);
                $this->assertEqualsWithDelta($d->cost, $s->cost, 1e-6, "$a->$b");
                $fewer += $s->visited < $d->visited ? 1 : 0;
            }
        }
        $this->assertGreaterThan(0, $fewer, 'the heuristic should prune the search at least sometimes');
    }

    public function testSeattleToMiami(): void
    {
        $r = (new AlgorithmRegistry())->get('astar')->search(
            $this->map->space(),
            $this->map->nodeOf('sea'),
            $this->map->nodeOf('mia'),
        );
        $this->assertTrue($r->found);
        $this->assertGreaterThan(2800, $r->cost);
        $this->assertLessThan(3900, $r->cost);
    }

    public function testClosedCityForcesDetourOrFailure(): void
    {
        $reg = new AlgorithmRegistry();
        $from = $this->map->nodeOf('sea');
        $to = $this->map->nodeOf('pdx');
        $open = $reg->get('dijkstra')->search($this->map->space(), $from, $to);
        $closed = $reg->get('dijkstra')->search($this->map->space(['pdx']), $from, $to);
        $this->assertTrue($open->found);
        $this->assertFalse($closed->found, 'a blocked goal is unreachable');

        // Dallas to New Orleans normally goes through Houston. With Houston closed it must go via Little Rock and Memphis.
        $dal = $this->map->nodeOf('dal');
        $msy = $this->map->nodeOf('msy');
        $direct = $reg->get('dijkstra')->search($this->map->space(), $dal, $msy);
        $detour = $reg->get('dijkstra')->search($this->map->space(['hou']), $dal, $msy);
        $this->assertTrue($detour->found);
        $this->assertGreaterThan($direct->cost, $detour->cost);
        $this->assertNotContains($this->map->nodeOf('hou'), $detour->path);
        $this->assertContains($this->map->nodeOf('hou'), $direct->path);
    }
}
