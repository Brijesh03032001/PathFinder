import test from "node:test";
import assert from "node:assert/strict";
import { advance, progressOf, revealCount } from "./playback.ts";

test("a negative first-frame delta never moves playback below zero (the original crash)", () => {
  const position = advance(0, -3.2, 220, 500);
  assert.equal(position, 0);
  assert.equal(Math.floor(position), 0, "index must not become -1");
});

test("advance moves at the requested speed and stops at the end", () => {
  assert.equal(advance(0, 1000, 100, 500), 100);
  assert.equal(advance(450, 1000, 100, 500), 500);
});

test("advance survives garbage input", () => {
  assert.equal(advance(10, Number.NaN, 100, 500), 10);
  assert.equal(advance(10, 1000, Number.NaN, 500), 10);
  assert.equal(advance(10, Number.POSITIVE_INFINITY, 100, 500), 10);
  assert.equal(advance(0, 1000, 100, 0), 0);
});

test("revealCount is an integer within bounds", () => {
  assert.equal(revealCount(-50, 80, 12), 0);
  assert.equal(revealCount(500, 80, 12), 12);
  assert.equal(revealCount(100, 80, 12), 8);
  assert.equal(revealCount(1000, 80, 0), 0);
  assert.ok(Number.isInteger(revealCount(123.456, 7, 30)));
});

test("progressOf stays within 0..1", () => {
  assert.equal(progressOf(-10, 1000), 0);
  assert.equal(progressOf(500, 1000), 0.5);
  assert.equal(progressOf(5000, 1000), 1);
  assert.equal(progressOf(100, 0), 1);
});
