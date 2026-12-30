"use client";

import { useSyncExternalStore } from "react";

export type Theme = "light" | "dark";

export const THEME_KEY = "pathlab-theme";

/** Runs in <head> before first paint so the page never flashes the wrong theme. */
export const THEME_INIT_SCRIPT = `(function(){try{var t=localStorage.getItem('${THEME_KEY}');if(t!=='light'&&t!=='dark'){t=matchMedia('(prefers-color-scheme: light)').matches?'light':'dark'}document.documentElement.dataset.theme=t}catch(e){document.documentElement.dataset.theme='dark'}})();`;

function read(): Theme {
  return document.documentElement.dataset.theme === "light" ? "light" : "dark";
}

function subscribe(onChange: () => void): () => void {
  const observer = new MutationObserver(onChange);
  observer.observe(document.documentElement, { attributes: true, attributeFilter: ["data-theme"] });
  return () => observer.disconnect();
}

/** Current theme. Server renders dark, the client corrects itself before hydration finishes painting. */
export function useTheme(): Theme {
  return useSyncExternalStore(subscribe, read, () => "dark");
}

export function setTheme(theme: Theme): void {
  document.documentElement.dataset.theme = theme;
  try {
    localStorage.setItem(THEME_KEY, theme);
  } catch {
    // Storage can be blocked (private mode). The choice still applies for this visit.
  }
}

/** Colours used when drawing on canvas, where CSS variables are not available. */
export interface Palette {
  board: string;
  open: string;
  wall: string;
  wallEdge: string;
  mud: string;
  mudDot: string;
  frontier: string;
  /** t runs 0 (first visited) to 1 (last visited). */
  visited: (t: number) => string;
  /** age 0 is the node visited a moment ago. */
  fresh: (age: number) => string;
  path: string;
  pathGlow: string;
  pathEdge: string;
  start: string;
  goal: string;
  label: string;
}

export const PALETTES: Record<Theme, Palette> = {
  dark: {
    board: "#0a1022",
    open: "#131c3a",
    wall: "#04060f",
    wallEdge: "#0c1330",
    mud: "#6f5128",
    mudDot: "#9a7439",
    frontier: "#22d3ee",
    visited: (t) => `hsl(${252 - 62 * t} 78% ${40 + 10 * t}%)`,
    fresh: (age) => `hsl(190 95% ${78 - age * 1.6}%)`,
    path: "#fbbf24",
    pathGlow: "rgba(251,191,36,0.75)",
    pathEdge: "#7c4a03",
    start: "#22c55e",
    goal: "#fb7185",
    label: "#e7ecf8",
  },
  light: {
    board: "#e6ecf9",
    open: "#ffffff",
    wall: "#1d2a52",
    wallEdge: "#2b3a6b",
    mud: "#d9b27a",
    mudDot: "#b88a4a",
    frontier: "#0891b2",
    visited: (t) => `hsl(${248 - 58 * t} 78% ${72 - 12 * t}%)`,
    fresh: (age) => `hsl(190 90% ${44 + age * 1.4}%)`,
    path: "#f59e0b",
    pathGlow: "rgba(245,158,11,0.55)",
    pathEdge: "#b45309",
    start: "#16a34a",
    goal: "#e11d48",
    label: "#16203d",
  },
};
