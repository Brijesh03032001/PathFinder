<?php

declare(strict_types=1);

namespace Tutor\Tutor;

/** Turns free text such as "new york", "NYC" or "salt lake" into a city id. */
final class CityResolver
{
    /** @var array<string,string> lower-cased name or id => id */
    private array $exact = [];
    /** @var array<string,string> */
    private array $names = [];

    /** @param list<array<string,mixed>> $cities */
    public function __construct(array $cities)
    {
        foreach ($cities as $c) {
            $id = (string) $c['id'];
            $name = strtolower((string) $c['name']);
            $this->exact[$id] = $id;
            $this->exact[$name] = $id;
            $this->names[$name] = $id;
        }
        // Common shorthands that are not simple prefixes.
        foreach (['la' => 'lax', 'sf' => 'sfo', 'ny' => 'nyc', 'vegas' => 'las', 'dc' => 'dca', 'philly' => 'phl', 'nola' => 'msy', 'slc' => 'slc', 'kc' => 'kci', 'okc' => 'okc', 'saint louis' => 'stl'] as $alias => $id) {
            if (isset($this->exact[$id])) {
                $this->exact[$alias] = $id;
            }
        }
    }

    public function resolve(string $text): ?string
    {
        $q = strtolower(trim(preg_replace('/[^a-z. ]+/i', '', $text) ?? ''));
        if ($q === '') {
            return null;
        }
        if (isset($this->exact[$q])) {
            return $this->exact[$q];
        }
        $matches = [];
        foreach ($this->names as $name => $id) {
            if (str_starts_with($name, $q)) {
                $matches[$id] = true;
            }
        }

        return count($matches) === 1 ? (string) array_key_first($matches) : null;
    }
}
