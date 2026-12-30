<?php

declare(strict_types=1);

namespace Pathfinder\Map;

/** The US highway graph loaded from data/usa.json. */
final class UsaMap
{
    /** Roads are on average about 15% longer than the straight line between two cities. */
    private const ROAD_FACTOR = 1.15;
    private const EARTH_RADIUS_MILES = 3958.8;

    /** @var list<City> */
    private array $cities = [];
    /** @var array<string,int> */
    private array $index = [];
    /** @var list<array{0:int,1:int}> */
    private array $roads = [];

    public function __construct(string $file)
    {
        $data = json_decode((string) file_get_contents($file), true, 512, JSON_THROW_ON_ERROR);
        foreach ($data['cities'] as $i => $c) {
            $this->cities[] = new City($c['id'], $c['name'], $c['state'], $c['lat'], $c['lon']);
            $this->index[$c['id']] = $i;
        }
        foreach ($data['roads'] as [$a, $b]) {
            $this->roads[] = [$this->index[$a], $this->index[$b]];
        }
    }

    public static function greatCircleMiles(City $a, City $b): float
    {
        $dLat = deg2rad($b->lat - $a->lat);
        $dLon = deg2rad($b->lon - $a->lon);
        $h = sin($dLat / 2) ** 2 + cos(deg2rad($a->lat)) * cos(deg2rad($b->lat)) * sin($dLon / 2) ** 2;

        return 2 * self::EARTH_RADIUS_MILES * asin(min(1.0, sqrt($h)));
    }

    public static function roadMiles(City $a, City $b): float
    {
        return round(self::greatCircleMiles($a, $b) * self::ROAD_FACTOR, 1);
    }

    /** @param list<string> $blockedIds city ids to close */
    public function space(array $blockedIds = []): GraphSpace
    {
        $blocked = [];
        foreach ($blockedIds as $id) {
            $blocked[$this->nodeOf($id)] = true;
        }

        return new GraphSpace($this->cities, $this->roads, $blocked);
    }

    public function nodeOf(string $id): int
    {
        return $this->index[$id] ?? throw new \InvalidArgumentException("Unknown city '$id'");
    }

    public function city(int $node): City
    {
        return $this->cities[$node];
    }

    /** @return array{cities:list<array<string,mixed>>,roads:list<array<string,mixed>>} */
    public function toArray(): array
    {
        return [
            'cities' => array_map(static fn (City $c) => $c->toArray(), $this->cities),
            'roads' => array_map(fn (array $r) => [
                'from' => $this->cities[$r[0]]->id,
                'to' => $this->cities[$r[1]]->id,
                'miles' => self::roadMiles($this->cities[$r[0]], $this->cities[$r[1]]),
            ], $this->roads),
        ];
    }
}
