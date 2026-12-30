<?php

declare(strict_types=1);

namespace Tutor\Tutor;

final class AlgorithmCard
{
    /** @param array<string,mixed> $a one entry of the pathfinder catalog */
    public static function render(array $a): string
    {
        return sprintf(
            "%s\n%s\nData structure: %s\nTime: %s | Space: %s\nOptimal: %s",
            $a['name'],
            $a['summary'],
            $a['dataStructure'],
            $a['time'],
            $a['space'],
            $a['optimal'],
        );
    }
}
