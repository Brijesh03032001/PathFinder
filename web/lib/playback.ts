/**
 * Pure animation arithmetic, kept out of React so it can be tested.
 *
 * Why the clamps matter: a requestAnimationFrame timestamp is the start of the frame, which can be a
 * few milliseconds *earlier* than a performance.now() read just before. Elapsed time can therefore be
 * slightly negative on the first frame, and an unclamped position would become -1 and crash the UI.
 */

const clamp = (value: number, min: number, max: number): number => Math.min(max, Math.max(min, value));

/** New playback position (in trace events) after `elapsedMs`, never outside 0..total. */
export function advance(position: number, elapsedMs: number, eventsPerSecond: number, total: number): number {
  const next = position + (Math.max(0, elapsedMs) / 1000) * Math.max(0, eventsPerSecond);
  return Number.isFinite(next) ? clamp(next, 0, Math.max(0, total)) : clamp(position, 0, Math.max(0, total));
}

/** How many of `length` items are revealed after `elapsedMs` at `perSecond`. Always an integer in 0..length. */
export function revealCount(elapsedMs: number, perSecond: number, length: number): number {
  const count = Math.floor((Math.max(0, elapsedMs) / 1000) * Math.max(0, perSecond));
  return clamp(Number.isFinite(count) ? count : 0, 0, Math.max(0, length));
}

/** Progress 0..1 after `elapsedMs` of a `durationMs` animation. */
export function progressOf(elapsedMs: number, durationMs: number): number {
  if (!(durationMs > 0)) return 1;
  return clamp(Math.max(0, elapsedMs) / durationMs, 0, 1);
}
