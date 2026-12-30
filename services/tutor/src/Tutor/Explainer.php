<?php

declare(strict_types=1);

namespace Tutor\Tutor;

use Tutor\Llm\LlmClient;
use Tutor\Llm\LlmUnavailable;

/**
 * Explains why algorithms behaved differently on a run.
 * The offline path is computed from the numbers alone, so the tutor still works with no API key
 * and the LLM is always handed the same verified facts to reason about.
 */
final class Explainer
{
    private const SYSTEM = <<<'TXT'
You are the tutor inside PathLab, an app that teaches pathfinding algorithms (BFS, DFS, Dijkstra, A*, Greedy best-first).
Use ONLY the run data supplied by the user message for numbers. Never invent a statistic.
Explain in plain language for a computer-science student: say what each algorithm did differently and why,
mention the data structure behind it, and end with one concrete takeaway. Keep it under 150 words. No markdown headings.
TXT;

    private const NAMES = [
        'bfs' => 'BFS', 'dfs' => 'DFS', 'dijkstra' => 'Dijkstra', 'astar' => 'A*', 'greedy' => 'Greedy',
    ];

    public function __construct(private readonly LlmClient $llm)
    {
    }

    /**
     * @param list<array<string,mixed>> $results summaries from the pathfinder service
     * @return array{text:string,source:string}
     */
    public function explainRun(array $results, string $question = ''): array
    {
        $results = $this->clean($results);
        if ($results === []) {
            return ['text' => 'Run at least one algorithm first, then I can explain the result.', 'source' => 'offline'];
        }
        $facts = $this->facts($results);
        $prompt = "Run data:\n" . $facts . "\n\nStudent question: " . ($question !== '' ? $question : 'Why did the algorithms behave differently?');

        try {
            return ['text' => $this->llm->complete(self::SYSTEM, [['role' => 'user', 'content' => $prompt]], 350), 'source' => 'llm'];
        } catch (LlmUnavailable) {
            return ['text' => $this->offline($results), 'source' => 'offline'];
        }
    }

    /**
     * @param list<array<string,mixed>> $results
     * @return list<array{algorithm:string,found:bool,cost:float,visited:int,pathLength:int}>
     */
    private function clean(array $results): array
    {
        $out = [];
        foreach ($results as $r) {
            $id = $r['algorithm'] ?? null;
            if (!is_string($id) || !isset(self::NAMES[$id])) {
                continue;
            }
            $out[] = [
                'algorithm' => $id,
                'found' => (bool) ($r['found'] ?? false),
                'cost' => (float) ($r['cost'] ?? 0),
                'visited' => (int) ($r['visited'] ?? 0),
                'pathLength' => (int) ($r['pathLength'] ?? 0),
            ];
        }

        return $out;
    }

    /** @param list<array{algorithm:string,found:bool,cost:float,visited:int,pathLength:int}> $results */
    private function facts(array $results): string
    {
        $lines = [];
        foreach ($results as $r) {
            $lines[] = sprintf(
                '- %s: %s, path cost %s, %d steps, %d nodes visited',
                self::NAMES[$r['algorithm']],
                $r['found'] ? 'found a path' : 'NO path found',
                rtrim(rtrim(number_format($r['cost'], 1, '.', ''), '0'), '.'),
                $r['pathLength'],
                $r['visited'],
            );
        }

        return implode("\n", $lines);
    }

    /** @param list<array{algorithm:string,found:bool,cost:float,visited:int,pathLength:int}> $results */
    private function offline(array $results): string
    {
        $found = array_values(array_filter($results, static fn (array $r) => $r['found']));
        if ($found === []) {
            return 'None of the algorithms found a path. The goal is walled off or its roads are closed, so the search ran out of nodes to expand.';
        }
        $best = min(array_column($found, 'cost'));
        $by = static function (string $id) use ($found): ?array {
            foreach ($found as $r) {
                if ($r['algorithm'] === $id) {
                    return $r;
                }
            }

            return null;
        };

        $parts = [];
        $optimal = array_values(array_filter($found, static fn (array $r) => abs($r['cost'] - $best) < 1e-6));
        $parts[] = sprintf(
            'The cheapest path costs %s, matched by %s.',
            rtrim(rtrim(number_format($best, 1, '.', ''), '0'), '.'),
            implode(', ', array_map(static fn (array $r) => self::NAMES[$r['algorithm']], $optimal)),
        );

        if (($a = $by('astar')) && ($d = $by('dijkstra')) && $d['visited'] > 0) {
            $saved = (int) round(100 * ($d['visited'] - $a['visited']) / $d['visited']);
            $parts[] = $saved > 0
                ? sprintf('A* visited %d nodes against Dijkstra\'s %d (%d%% fewer): its heuristic steers the priority queue toward the goal, and the answer is identical.', $a['visited'], $d['visited'], $saved)
                : sprintf('A* and Dijkstra visited a similar number of nodes (%d and %d) here, so the heuristic had little to prune.', $a['visited'], $d['visited']);
        }
        if (($g = $by('greedy')) && $g['cost'] > $best + 1e-6) {
            $parts[] = sprintf('Greedy chased the goal and paid for it: its path costs %s, above the best %s, because it never looks at the cost already spent.', rtrim(rtrim(number_format($g['cost'], 1, '.', ''), '0'), '.'), rtrim(rtrim(number_format($best, 1, '.', ''), '0'), '.'));
        }
        if (($f = $by('dfs')) && $f['cost'] > $best * 1.2) {
            $parts[] = sprintf('DFS found a path but it is %d%% costlier than the best, since a stack dives down the first branch and takes whatever route it finds first.', (int) round(100 * ($f['cost'] - $best) / $best));
        }
        if (($b = $by('bfs')) && $b['cost'] > $best + 1e-6) {
            $parts[] = 'BFS minimises the number of steps, not the cost, so it paid extra for terrain that Dijkstra and A* avoided.';
        }

        return implode(' ', $parts);
    }
}
