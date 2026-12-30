export type AlgoId = "bfs" | "dfs" | "dijkstra" | "astar" | "greedy";

/** [0, node, from] = discovered, [1, node] = visited. Produced by the PHP pathfinder service. */
export type TraceEvent = [0, number, number] | [1, number];

export interface RunResult {
  algorithm: AlgoId;
  found: boolean;
  cost: number;
  pathLength: number;
  visited: number;
  maxFrontier: number;
  durationMs: number;
  path: number[];
  events: TraceEvent[];
  // Only present on road-trip results.
  pathIds?: string[];
  miles?: number;
  driveHours?: number;
}

export interface Grid {
  rows: number;
  cols: number;
  /** 0 open, 1 wall, 2 mud */
  cells: number[];
  start: number;
  goal: number;
}

export interface MazeResponse extends Grid {
  seed: number;
  generator: string;
}

export interface City {
  id: string;
  name: string;
  state: string;
  lat: number;
  lon: number;
}

export interface Road {
  from: string;
  to: string;
  miles: number;
}

export interface AlgoInfo {
  id: AlgoId;
  name: string;
  dataStructure: string;
  optimal: string;
  time: string;
  space: string;
  summary: string;
}

export interface RunStat {
  kind: "grid" | "map";
  algorithm: AlgoId;
  runs: number;
  successRate: number;
  avgVisited: number;
  avgCost: number;
  avgDurationMs: number;
}
