<?php

declare(strict_types=1);

namespace Pathfinder\Search;

interface Algorithm
{
    /** Stable machine name, e.g. "astar". */
    public function id(): string;

    public function search(SearchSpace $space, int $start, int $goal): SearchResult;
}
