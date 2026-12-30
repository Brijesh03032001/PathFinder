# Algorithms and data structures

Everything in `services/pathfinder` is plain PHP 8.3 with no algorithm libraries. Each algorithm uses the data structure it is normally taught with, from PHP's SPL.

| Algorithm | Frontier structure | Cost-aware | Optimal | Time | Space |
|---|---|---|---|---|---|
| BFS | `SplQueue` (FIFO) | no, counts steps | fewest steps only | O(V + E) | O(V) |
| DFS | `SplStack` (LIFO) | no | no | O(V + E) | O(V) |
| Dijkstra | `SplPriorityQueue` (min-heap) | yes | yes, for non-negative costs | O((V + E) log V) | O(V) |
| A\* | `SplPriorityQueue` | yes | yes, with an admissible heuristic | O(E) best, exponential worst | O(V) |
| Greedy best-first | `SplPriorityQueue` | no, heuristic only | no | O(E) typical | O(V) |

## The one-line difference

Dijkstra, A\* and Greedy share an implementation (`BestFirst`). They differ only in how a node is ranked, where `g` is the cost so far and `h` the estimate to the goal.

| Algorithm | Priority |
|---|---|
| Dijkstra | `g` |
| A\* | `g + h` |
| Greedy | `h` |

`SplPriorityQueue` is a max-heap, so priorities are negated. Ties are broken by insertion order, which makes every run deterministic.

```mermaid
flowchart TD
    start([start node]) --> push[push start with priority]
    push --> loop{frontier empty?}
    loop -- yes --> fail([no path])
    loop -- no --> pop[pop best node]
    pop --> stale{already closed or<br/>worse than best known?}
    stale -- yes --> loop
    stale -- no --> close[mark closed, record visit]
    close --> goal{is goal?}
    goal -- yes --> done([rebuild path from parents])
    goal -- no --> expand[for each open neighbour]
    expand --> better{cheaper route<br/>than known?}
    better -- no --> loop
    better -- yes --> update[update cost and parent,<br/>push with new priority]
    update --> loop
```

Stale entries are skipped on pop (lazy deletion) instead of being removed from the heap, since SPL heaps cannot decrease a key.

## Heuristics and why A\* stays optimal

A heuristic is admissible when it never overestimates the true remaining cost.

- **Grid:** Manhattan distance. Every step costs at least 1, so the estimate is a lower bound.
- **Road map:** great-circle (straight-line) miles. Each road is stored as straight-line distance multiplied by 1.15, so a road is never shorter than the straight line.

Both are also consistent, so a node is never reopened after it is closed. The test suite checks that A\* returns the same cost as Dijkstra for every sampled city pair and for many random mazes, and that it never visits more nodes than Dijkstra.

Road distances are an estimate (straight-line miles times 1.15), not routed mileage.

## Terrain

On grids, a cell is open (cost 1), a wall (impassable) or mud (cost 5 to enter). This is what separates the algorithms:

- BFS treats mud as cost 1, so it can return a path that is shortest in steps but expensive.
- Dijkstra and A\* walk around mud when the detour is cheaper.
- Greedy ignores the cost already paid.

## Trace format

Each search records what it did so the UI can replay it. Events are compact arrays:

| Event | Meaning |
|---|---|
| `[0, node, from]` | node discovered (added to the frontier) through `from`, or `-1` for the start |
| `[1, node]` | node visited (removed from the frontier and expanded) |

The browser's `Replayer` rebuilds the state at any point by applying events in order, and rewinds by replaying from the start. See [frontend.md](frontend.md).

## Maze generators

Mazes are built on a `(2h + 1) × (2w + 1)` grid. Logical cells sit on odd coordinates and the cell between two neighbours is the wall that gets carved to join them. The same seed always gives the same maze (`Mt19937`).

| Generator | Technique | Structure | Character |
|---|---|---|---|
| Recursive backtracker | randomised DFS with an explicit `SplStack` | stack | long winding corridors, few dead ends |
| Randomised Prim | grow from one cell by picking random frontier edges | random-access list with swap-remove | many short dead ends |
| Randomised Kruskal | shuffle every wall, remove it if it joins two regions | Union-Find (`DisjointSet`, path compression + union by rank) | uniform texture |

All three produce a spanning tree, so there is exactly one route between any two cells. That is a problem for teaching, because every algorithm then finds the same path. The `loops` option removes a fraction of the remaining walls to create alternatives, and `mud` scatters costly cells. Those two options are what make the algorithms behave differently.

A perfect maze of `h × w` logical cells has exactly `h·w − 1` passages. The tests assert this, and that every open cell is reachable.

## The road graph

`services/pathfinder/data/usa.json` holds 52 cities with latitude and longitude, and 86 undirected highway links modelled on the Interstate network. A test checks that the graph is connected and that every road is at least as long as the straight line between its endpoints.

A closed city is simply removed from `neighbors()`. If closing it disconnects start from goal, every algorithm reports `found: false`.

## Complexity notes

- **BFS** marks nodes when they are enqueued, so each node enters the queue once.
- **DFS** marks nodes when they are popped, so a node can be pushed several times but is expanded once. The path it finds depends on neighbour order, which is fixed (up, right, down, left).
- **Dijkstra and A\*** can push a node more than once. The heap is bounded by the number of edges.
- **Greedy** never reopens a node, which is what makes it fast and what makes its path unreliable.
