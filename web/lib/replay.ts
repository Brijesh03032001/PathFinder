import type { TraceEvent } from "./types";

export const UNSEEN = 0;
export const FRONTIER = 1;
export const VISITED = 2;

/**
 * Rebuilds the state of a search from the trace the PHP engine recorded.
 * seek() moves forward incrementally and rewinds by replaying from the start.
 * (Written without TypeScript-only syntax such as parameter properties so Node can run its tests directly.)
 */
export class Replayer {
  readonly state: Uint8Array;
  /** Latest node that discovered each node, or -1. */
  readonly parent: Int32Array;
  /** Order in which nodes were visited, or -1. */
  readonly rank: Int32Array;
  index = 0;
  visited = 0;
  frontier = 0;
  last = -1;
  private readonly events: TraceEvent[];

  constructor(size: number, events: TraceEvent[]) {
    this.events = events;
    this.state = new Uint8Array(size);
    this.parent = new Int32Array(size).fill(-1);
    this.rank = new Int32Array(size).fill(-1);
  }

  get total(): number {
    return this.events.length;
  }

  seek(to: number): void {
    const target = Math.max(0, Math.min(this.events.length, Math.floor(to)));
    if (target < this.index) this.reset();
    while (this.index < target) this.apply(this.events[this.index++]);
  }

  private reset(): void {
    this.state.fill(UNSEEN);
    this.parent.fill(-1);
    this.rank.fill(-1);
    this.index = 0;
    this.visited = 0;
    this.frontier = 0;
    this.last = -1;
  }

  private apply(e: TraceEvent): void {
    const node = e[1];
    if (e[0] === 0) {
      if (this.state[node] === UNSEEN) {
        this.state[node] = FRONTIER;
        this.frontier++;
      }
      this.parent[node] = e[2];
    } else {
      if (this.state[node] === FRONTIER) this.frontier--;
      if (this.state[node] !== VISITED) {
        this.state[node] = VISITED;
        this.rank[node] = this.visited++;
      }
      this.last = node;
    }
  }
}

/** prefix[i] = how many nodes were visited within the first i events. Lets the UI show live counters without a Replayer. */
export function visitedPrefix(events: TraceEvent[]): Uint32Array {
  const prefix = new Uint32Array(events.length + 1);
  for (let i = 0; i < events.length; i++) prefix[i + 1] = prefix[i] + (events[i][0] === 1 ? 1 : 0);
  return prefix;
}
