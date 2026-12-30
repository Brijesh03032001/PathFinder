<?php

declare(strict_types=1);

namespace Gateway\Repo;

use Gateway\Db\Database;

/** Every algorithm run is stored, so the dashboard can show real averages instead of canned numbers. */
final class RunRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    /**
     * @param 'grid'|'map' $kind
     * @param array<mixed> $results result rows from the pathfinder service
     */
    public function record(string $kind, array $results): int
    {
        $stmt = $this->db->pdo()->prepare('INSERT INTO runs (kind, algorithm, found, visited, cost, duration_ms) VALUES (?, ?, ?, ?, ?, ?)');
        $n = 0;
        foreach ($results as $r) {
            if (!is_array($r) || !isset($r['algorithm']) || !is_string($r['algorithm'])) {
                continue;
            }
            $stmt->execute([
                $kind,
                substr($r['algorithm'], 0, 16),
                empty($r['found']) ? 0 : 1,
                max(0, (int) ($r['visited'] ?? 0)),
                (float) ($r['cost'] ?? 0),
                (float) ($r['durationMs'] ?? 0),
            ]);
            $n++;
        }

        return $n;
    }

    /** @return list<array{kind:string,algorithm:string,runs:int,successRate:float,avgVisited:float,avgCost:float,avgDurationMs:float}> */
    public function stats(): array
    {
        $statement = $this->db->pdo()->query(
            'SELECT kind, algorithm, COUNT(*) AS runs, AVG(found) AS success_rate,
                    AVG(visited) AS avg_visited, AVG(CASE WHEN found = 1 THEN cost END) AS avg_cost, AVG(duration_ms) AS avg_duration
             FROM runs GROUP BY kind, algorithm ORDER BY kind, algorithm',
        ) ?: throw new \RuntimeException('stats query failed');
        $rows = $statement->fetchAll();

        return array_values(array_map(static fn (array $r) => [
            'kind' => (string) $r['kind'],
            'algorithm' => (string) $r['algorithm'],
            'runs' => (int) $r['runs'],
            'successRate' => round((float) $r['success_rate'], 3),
            'avgVisited' => round((float) $r['avg_visited'], 1),
            'avgCost' => round((float) $r['avg_cost'], 1),
            'avgDurationMs' => round((float) $r['avg_duration'], 3),
        ], $rows));
    }
}
