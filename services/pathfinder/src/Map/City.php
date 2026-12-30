<?php

declare(strict_types=1);

namespace Pathfinder\Map;

final readonly class City
{
    public function __construct(
        public string $id,
        public string $name,
        public string $state,
        public float $lat,
        public float $lon,
    ) {
    }

    /** @return array<string,mixed> */
    public function toArray(): array
    {
        return ['id' => $this->id, 'name' => $this->name, 'state' => $this->state, 'lat' => $this->lat, 'lon' => $this->lon];
    }
}
