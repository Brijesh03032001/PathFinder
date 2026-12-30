"use client";

import { useCallback, useEffect, useRef, useState, useSyncExternalStore } from "react";
import { api } from "./api";
import { advance, progressOf, revealCount } from "./playback";

/**
 * Drives a replay. `index` is how many trace events have been applied.
 * Speed is in events per second, so the same speed feels the same on small and large mazes.
 */
export function usePlayback(total: number, initialSpeed = 220) {
  const [index, setIndex] = useState(0);
  const [playing, setPlaying] = useState(false);
  const [speed, setSpeed] = useState(initialSpeed);
  const acc = useRef(0);
  const speedRef = useRef(speed);
  const totalRef = useRef(total);

  useEffect(() => {
    speedRef.current = speed;
    totalRef.current = total;
  }, [speed, total]);

  // "Playing" with nothing to play yet (results still loading) waits instead of finishing instantly.
  const active = playing && total > 0;

  useEffect(() => {
    if (!active) return;
    let raf = 0;
    let last = performance.now();
    const tick = (now: number) => {
      acc.current = advance(acc.current, now - last, speedRef.current, totalRef.current);
      last = now;
      setIndex(Math.floor(acc.current));
      if (acc.current >= totalRef.current) {
        setPlaying(false);
        return;
      }
      raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [active]);

  const seek = useCallback((i: number) => {
    acc.current = i;
    setIndex(i);
  }, []);
  const pause = useCallback(() => setPlaying(false), []);
  const play = useCallback(() => {
    if (acc.current >= totalRef.current) {
      acc.current = 0;
      setIndex(0);
    }
    setPlaying(true);
  }, []);
  const restart = useCallback(() => {
    acc.current = 0;
    setIndex(0);
    setPlaying(true);
  }, []);
  const reset = useCallback(() => {
    acc.current = 0;
    setIndex(0);
    setPlaying(false);
  }, []);

  return { index: Math.max(0, Math.min(Math.floor(index), total)), playing: active, speed, setSpeed, seek, play, pause, restart, reset, finished: total > 0 && index >= total };
}

/** Counts 0..length at a steady rate once active, and is 0 whenever inactive. */
export function useReveal(length: number, active: boolean, perSecond = 90): number {
  const [count, setCount] = useState(0);
  useEffect(() => {
    if (!active) return;
    let raf = 0;
    const t0 = performance.now();
    const tick = (now: number) => {
      const c = revealCount(now - t0, perSecond, length);
      setCount(c);
      if (c < length) raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [active, length, perSecond]);
  return active ? count : 0;
}

/** Eased 0..1 progress over `ms` once active, 0 whenever inactive. */
export function useProgress(active: boolean, ms: number): number {
  const [p, setP] = useState(0);
  useEffect(() => {
    if (!active) return;
    let raf = 0;
    const t0 = performance.now();
    const tick = (now: number) => {
      const t = progressOf(now - t0, ms);
      setP(t);
      if (t < 1) raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [active, ms]);
  return active ? p : 0;
}

/** Animates a number up to its target. */
export function useCountUp(target: number, ms = 900): number {
  const [value, setValue] = useState(0);
  useEffect(() => {
    let raf = 0;
    const t0 = performance.now();
    const tick = (now: number) => {
      const t = progressOf(now - t0, ms);
      setValue(target * (1 - Math.pow(1 - t, 3)));
      if (t < 1) raf = requestAnimationFrame(tick);
    };
    raf = requestAnimationFrame(tick);
    return () => cancelAnimationFrame(raf);
  }, [target, ms]);
  return value;
}

/** A string persisted in localStorage that stays in sync across components and tabs. */
export function useStored(key: string): [string, (value: string) => void] {
  const event = `pathlab:${key}`;
  const subscribe = useCallback(
    (onChange: () => void) => {
      window.addEventListener("storage", onChange);
      window.addEventListener(event, onChange);
      return () => {
        window.removeEventListener("storage", onChange);
        window.removeEventListener(event, onChange);
      };
    },
    [event],
  );
  const read = useCallback(() => {
    try {
      return localStorage.getItem(key) ?? "";
    } catch {
      return "";
    }
  }, [key]);
  const value = useSyncExternalStore(subscribe, read, () => "");
  const write = useCallback(
    (v: string) => {
      try {
        localStorage.setItem(key, v);
      } catch {
        // Storage may be blocked. The value then only lives until reload.
      }
      window.dispatchEvent(new Event(event));
    },
    [key, event],
  );
  return [value, write];
}

export interface SystemStatus {
  services: Record<"gateway" | "pathfinder" | "tutor" | "database", "ok" | "down" | "degraded">;
  llmConfigured: boolean;
  whatsappConfigured: boolean;
}

/** Loads /api/status once. `null` while loading, `"error"` when the gateway cannot be reached. */
export function useStatus(): SystemStatus | null | "error" {
  const [status, setStatus] = useState<SystemStatus | null | "error">(null);
  useEffect(() => {
    let alive = true;
    api<SystemStatus>("status")
      .then((s) => alive && setStatus(s))
      .catch(() => alive && setStatus("error"));
    return () => {
      alive = false;
    };
  }, []);
  return status;
}
