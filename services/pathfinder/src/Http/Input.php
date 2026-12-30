<?php

declare(strict_types=1);

namespace Pathfinder\Http;

use Pathfinder\Search\AlgorithmRegistry;

/** Validation helpers for request bodies. Every failure is an InvalidArgumentException, rendered as HTTP 422. */
final class Input
{
    /** @param array<string,mixed> $body */
    public static function int(array $body, string $key, ?int $default = null, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): int
    {
        $value = $body[$key] ?? $default;
        if (!is_int($value)) {
            throw new \InvalidArgumentException("'$key' must be an integer");
        }
        if ($value < $min || $value > $max) {
            throw new \InvalidArgumentException("'$key' must be between $min and $max");
        }

        return $value;
    }

    /** @param array<string,mixed> $body */
    public static function float(array $body, string $key, float $default, float $min, float $max): float
    {
        $value = $body[$key] ?? $default;
        if (!is_int($value) && !is_float($value)) {
            throw new \InvalidArgumentException("'$key' must be a number");
        }
        if ($value < $min || $value > $max) {
            throw new \InvalidArgumentException("'$key' must be between $min and $max");
        }

        return (float) $value;
    }

    /** @param array<string,mixed> $body */
    public static function string(array $body, string $key, ?string $default = null): string
    {
        $value = $body[$key] ?? $default;
        if (!is_string($value) || $value === '') {
            throw new \InvalidArgumentException("'$key' must be a non-empty string");
        }

        return $value;
    }

    /**
     * @param array<string,mixed> $body
     * @return list<string>
     */
    public static function algorithms(array $body, AlgorithmRegistry $registry): array
    {
        $ids = $body['algorithms'] ?? $registry->ids();
        if (!is_array($ids) || $ids === [] || !array_is_list($ids)) {
            throw new \InvalidArgumentException("'algorithms' must be a non-empty list");
        }
        foreach ($ids as $id) {
            if (!is_string($id) || !in_array($id, $registry->ids(), true)) {
                throw new \InvalidArgumentException('Unknown algorithm. Valid: ' . implode(', ', $registry->ids()));
            }
        }

        return array_values(array_unique($ids));
    }
}
