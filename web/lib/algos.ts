import type { AlgoId } from "./types";

export interface AlgoMeta {
  id: AlgoId;
  label: string;
  /** Same colour works on both themes. */
  color: string;
  tag: string;
  structure: string;
}

export const ALGOS: AlgoMeta[] = [
  { id: "bfs", label: "BFS", color: "#0ea5e9", tag: "Fewest steps", structure: "Queue" },
  { id: "dfs", label: "DFS", color: "#a855f7", tag: "Dives deep", structure: "Stack" },
  { id: "dijkstra", label: "Dijkstra", color: "#10b981", tag: "Cheapest, explores wide", structure: "Min-heap" },
  { id: "astar", label: "A*", color: "#f59e0b", tag: "Cheapest, guided", structure: "Min-heap + heuristic" },
  { id: "greedy", label: "Greedy", color: "#f43f5e", tag: "Fast, not optimal", structure: "Min-heap (h only)" },
];

export const ALGO_BY_ID = Object.fromEntries(ALGOS.map((a) => [a.id, a])) as Record<AlgoId, AlgoMeta>;
