import test from "node:test";
import assert from "node:assert/strict";
import { FRONTIER, Replayer, UNSEEN, VISITED, visitedPrefix } from "./replay.ts";
import type { TraceEvent } from "./types.ts";

const events: TraceEvent[] = [
  [0, 0, -1],
  [1, 0],
  [0, 1, 0],
  [0, 2, 0],
  [1, 1],
  [0, 2, 1], // node 2 found again through a better parent
  [1, 2],
];

test("forward replay tracks frontier, visited and parents", () => {
  const r = new Replayer(4, events);
  r.seek(4);
  assert.equal(r.state[0], VISITED);
  assert.equal(r.state[1], FRONTIER);
  assert.equal(r.state[2], FRONTIER);
  assert.equal(r.state[3], UNSEEN);
  assert.equal(r.frontier, 2);
  assert.equal(r.visited, 1);
  assert.equal(r.parent[1], 0);
});

test("a later discovery replaces the parent but does not double count the frontier", () => {
  const r = new Replayer(4, events);
  r.seek(6);
  assert.equal(r.parent[2], 1);
  assert.equal(r.frontier, 1);
});

test("full replay visits in order", () => {
  const r = new Replayer(4, events);
  r.seek(99);
  assert.equal(r.index, events.length);
  assert.deepEqual(Array.from(r.rank), [0, 1, 2, -1]);
  assert.equal(r.last, 2);
  assert.equal(r.frontier, 0);
});

test("seeking backwards gives exactly the same state as a fresh replay", () => {
  const a = new Replayer(4, events);
  a.seek(7);
  a.seek(3);
  const b = new Replayer(4, events);
  b.seek(3);
  assert.deepEqual(Array.from(a.state), Array.from(b.state));
  assert.deepEqual(Array.from(a.parent), Array.from(b.parent));
  assert.deepEqual(Array.from(a.rank), Array.from(b.rank));
  assert.equal(a.frontier, b.frontier);
  assert.equal(a.visited, b.visited);
});

test("seek clamps out-of-range values", () => {
  const r = new Replayer(4, events);
  r.seek(-5);
  assert.equal(r.index, 0);
  r.seek(1e9);
  assert.equal(r.index, events.length);
});

test("visitedPrefix counts visit events cumulatively", () => {
  assert.deepEqual(Array.from(visitedPrefix(events)), [0, 0, 1, 1, 1, 2, 2, 3]);
});
