<?php

declare(strict_types=1);

namespace Pathfinder\Search;

/** Teaching metadata for each algorithm. Shown in the UI and fed to the AI tutor as ground truth. */
final class Catalog
{
    /** @return list<array<string,mixed>> */
    public static function all(): array
    {
        return [
            [
                'id' => 'bfs',
                'name' => 'Breadth-First Search',
                'dataStructure' => 'Queue (SplQueue)',
                'optimal' => 'fewest steps only',
                'time' => 'O(V + E)',
                'space' => 'O(V)',
                'summary' => 'Explores in rings of equal step count. Guarantees the fewest steps but ignores terrain cost such as mud.',
            ],
            [
                'id' => 'dfs',
                'name' => 'Depth-First Search',
                'dataStructure' => 'Stack (SplStack)',
                'optimal' => 'no',
                'time' => 'O(V + E)',
                'space' => 'O(V)',
                'summary' => 'Dives down one branch before backing up. Finds a path quickly in a maze but the path is usually long.',
            ],
            [
                'id' => 'dijkstra',
                'name' => "Dijkstra's Algorithm",
                'dataStructure' => 'Priority queue / min-heap (SplPriorityQueue)',
                'optimal' => 'yes, for non-negative costs',
                'time' => 'O((V + E) log V)',
                'space' => 'O(V)',
                'summary' => 'Always expands the cheapest known node. Optimal on weighted graphs but searches in every direction.',
            ],
            [
                'id' => 'astar',
                'name' => 'A* Search',
                'dataStructure' => 'Priority queue / min-heap (SplPriorityQueue)',
                'optimal' => 'yes, when the heuristic never overestimates',
                'time' => 'O(E) in the best case, exponential in the worst case',
                'space' => 'O(V)',
                'summary' => 'Dijkstra plus a heuristic that pulls the search toward the goal. Same optimal answer, usually far fewer nodes.',
            ],
            [
                'id' => 'greedy',
                'name' => 'Greedy Best-First Search',
                'dataStructure' => 'Priority queue / min-heap (SplPriorityQueue)',
                'optimal' => 'no',
                'time' => 'O(E) typical',
                'space' => 'O(V)',
                'summary' => 'Ranks nodes by the heuristic alone. Very fast when the way is clear, but walls can trap it into long detours.',
            ],
        ];
    }
}
