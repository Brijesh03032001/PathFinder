<?php

declare(strict_types=1);

namespace Tutor\Tutor;

use Random\Randomizer;
use Tutor\Store\StateStore;
use Tutor\Upstream\Pathfinder;
use Tutor\Upstream\PathfinderUnavailable;

/**
 * Multiple-choice quiz. Answers are decided by the real engine or by the catalog, never by an LLM,
 * so a question can never have a wrong answer key.
 */
final class Quiz
{
    private const SPL = ['SplQueue', 'SplStack', 'SplPriorityQueue', 'SplObjectStorage'];

    private const NAMES = ['bfs' => 'BFS', 'dfs' => 'DFS', 'dijkstra' => 'Dijkstra', 'astar' => 'A*', 'greedy' => 'Greedy'];

    /** @var list<array{0:string,1:string,2:list<string>,3:string}> prompt, correct, wrong options, explanation */
    private const BANK = [
        [
            'A* is guaranteed to return the cheapest path only if its heuristic...',
            'never overestimates the true remaining cost',
            ['always equals the straight-line distance', 'is computed with a stack', 'ignores the cost already travelled'],
            'An admissible heuristic (one that never overestimates) keeps A* from skipping the optimal route.',
        ],
        [
            'Kruskal\'s maze generator uses which structure to avoid creating loops?',
            'Union-Find (disjoint set)',
            ['A min-heap', 'A queue', 'A binary search tree'],
            'Union-Find tells whether two cells are already connected, so a wall is only removed when it joins two separate regions.',
        ],
        [
            'In a perfect maze (exactly one route between any two cells), which statement is true?',
            'Every algorithm that finds the goal returns the same path',
            ['A* always visits fewer cells than BFS', 'Dijkstra beats BFS on path cost', 'DFS returns a longer path than BFS'],
            'With a single route there is nothing to optimise. The algorithms differ only in how many cells they visit, which is why PathLab can add loops.',
        ],
        [
            'Dijkstra\'s algorithm is not correct on graphs that contain...',
            'negative edge weights',
            ['cycles', 'more than 1000 nodes', 'unreachable nodes'],
            'Dijkstra assumes that once a node is expanded its cost can never improve. A negative edge breaks that assumption.',
        ],
        [
            'What is the time complexity of Dijkstra with a binary heap?',
            'O((V + E) log V)',
            ['O(V)', 'O(V^2 E)', 'O(log V)'],
            'Each edge may push one entry into the heap, and each heap operation costs O(log V).',
        ],
        [
            'On a grid that contains mud (extra-costly tiles), why can BFS return a more expensive path than Dijkstra?',
            'BFS counts steps and ignores tile cost',
            ['BFS uses a stack', 'BFS needs a heuristic', 'BFS cannot cross mud'],
            'BFS finds the fewest steps. Dijkstra minimises total cost, so it walks around mud when the detour is cheaper.',
        ],
        [
            'In A*, the priority used to order the frontier is...',
            'g + h (cost so far plus estimate to the goal)',
            ['g only', 'h only', 'the number of steps taken'],
            'g alone is Dijkstra, h alone is Greedy best-first. A* adds them, which keeps optimality and adds direction.',
        ],
    ];

    public function __construct(
        private readonly Pathfinder $pathfinder,
        private readonly StateStore $store,
        private readonly Randomizer $rng = new Randomizer(),
    ) {
    }

    /** @return array{id:string,prompt:string,options:list<string>} */
    public function next(): array
    {
        [$prompt, $correct, $wrong, $explanation] = $this->build();
        $options = $this->rng->shuffleArray([$correct, ...$wrong]);
        $correctIndex = (int) array_search($correct, $options, true);

        $id = bin2hex($this->rng->getBytes(4));
        $this->store->set("quiz:$id", json_encode(['correct' => $correctIndex, 'explanation' => $explanation], JSON_THROW_ON_ERROR), 3600);

        return ['id' => $id, 'prompt' => $prompt, 'options' => $options];
    }

    /** @return array{correct:bool,correctIndex:int,explanation:string} */
    public function answer(string $id, int $choice): array
    {
        $raw = $this->store->get("quiz:$id");
        if ($raw === null) {
            throw new \InvalidArgumentException('This question has expired. Ask for a new one.');
        }
        /** @var array{correct:int,explanation:string} $data */
        $data = json_decode($raw, true, 512, JSON_THROW_ON_ERROR);

        return ['correct' => $choice === $data['correct'], 'correctIndex' => $data['correct'], 'explanation' => $data['explanation']];
    }

    /** @return array{0:string,1:string,2:list<string>,3:string} */
    private function build(): array
    {
        $kind = $this->rng->getInt(0, 2);
        try {
            if ($kind === 1) {
                return $this->splQuestion();
            }
            if ($kind === 2) {
                return $this->runQuestion() ?? $this->bankQuestion();
            }
        } catch (PathfinderUnavailable) {
            // Fall through to a question that needs no network.
        }

        return $this->bankQuestion();
    }

    /** @return array{0:string,1:string,2:list<string>,3:string} */
    private function bankQuestion(): array
    {
        return self::BANK[$this->rng->getInt(0, count(self::BANK) - 1)];
    }

    /** @return array{0:string,1:string,2:list<string>,3:string} */
    private function splQuestion(): array
    {
        $candidates = [];
        foreach ($this->pathfinder->algorithms() as $a) {
            if (preg_match('/\((Spl\w+)\)/', (string) ($a['dataStructure'] ?? ''), $m) === 1) {
                $candidates[] = [(string) $a['name'], $m[1], (string) $a['dataStructure']];
            }
        }
        if ($candidates === []) {
            return $this->bankQuestion();
        }
        [$name, $spl, $full] = $candidates[$this->rng->getInt(0, count($candidates) - 1)];

        return [
            "Which PHP SPL class does PathLab use to power $name?",
            $spl,
            array_values(array_diff(self::SPL, [$spl])),
            "$name keeps its frontier in: $full.",
        ];
    }

    /** @return array{0:string,1:string,2:list<string>,3:string}|null */
    private function runQuestion(): ?array
    {
        $cities = $this->pathfinder->cities();
        if (count($cities) < 4) {
            return null;
        }
        $ids = ['bfs', 'dfs', 'dijkstra', 'astar'];
        for ($try = 0; $try < 10; $try++) {
            $a = $cities[$this->rng->getInt(0, count($cities) - 1)];
            $b = $cities[$this->rng->getInt(0, count($cities) - 1)];
            if ($a['id'] === $b['id']) {
                continue;
            }
            $results = $this->pathfinder->route((string) $a['id'], (string) $b['id'], $ids);
            if (count($results) !== 4 || in_array(false, array_column($results, 'found'), true)) {
                continue;
            }
            $visited = array_column($results, 'visited', 'algorithm');
            asort($visited);
            $sorted = array_values($visited);
            if ($sorted[0] === $sorted[1]) {
                continue;
            }
            $winner = (string) array_key_first($visited);
            $summary = [];
            foreach ($ids as $id) {
                $summary[] = self::NAMES[$id] . ' ' . $visited[$id];
            }

            return [
                "Driving from {$a['name']} to {$b['name']}, which of these algorithms visits the fewest cities?",
                self::NAMES[$winner],
                array_values(array_map(static fn (string $id) => self::NAMES[$id], array_diff($ids, [$winner]))),
                'Cities visited: ' . implode(', ', $summary) . '. This is a real run of the PathLab engine.',
            ];
        }

        return null;
    }
}
