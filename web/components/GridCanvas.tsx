"use client";

import { useEffect, useMemo, useRef, useState } from "react";
import { Replayer, FRONTIER, VISITED } from "@/lib/replay";
import { PALETTES, useTheme, type Palette } from "@/lib/theme";
import type { Grid, RunResult } from "@/lib/types";

interface Props {
  grid: Grid;
  result?: RunResult;
  /** Number of trace events applied so far. */
  index: number;
  /** How many nodes of the final path to show. */
  pathReveal: number;
  /** Called with the cell under the pointer while drawing. Omit for a read-only board. */
  onPaint?: (node: number) => void;
  maxWidth?: number;
}

const FRESH_WINDOW = 26;

function drawBoard(
  ctx: CanvasRenderingContext2D,
  grid: Grid,
  cell: number,
  pal: Palette,
  rep: Replayer | null,
  path: number[],
  pathReveal: number,
  totalVisited: number,
) {
  const { rows, cols } = grid;
  const w = cols * cell;
  const h = rows * cell;
  ctx.clearRect(0, 0, w, h);
  ctx.fillStyle = pal.board;
  ctx.fillRect(0, 0, w, h);

  const gap = cell >= 9 ? 1 : 0;
  const radius = cell >= 14 ? Math.min(5, cell * 0.22) : 0;
  const box = (x: number, y: number) => {
    if (radius > 0) {
      ctx.beginPath();
      ctx.roundRect(x + gap, y + gap, cell - gap * 2, cell - gap * 2, radius);
      ctx.fill();
    } else {
      ctx.fillRect(x + gap, y + gap, cell - gap * 2, cell - gap * 2);
    }
  };

  for (let r = 0; r < rows; r++) {
    for (let c = 0; c < cols; c++) {
      const n = r * cols + c;
      const x = c * cell;
      const y = r * cell;
      const kind = grid.cells[n];

      if (kind === 1) {
        ctx.fillStyle = pal.wall;
        ctx.fillRect(x, y, cell, cell);
        if (cell >= 9) {
          ctx.fillStyle = pal.wallEdge;
          box(x, y);
        }
        continue;
      }

      ctx.fillStyle = kind === 2 ? pal.mud : pal.open;
      box(x, y);
      if (kind === 2 && cell >= 9) {
        ctx.fillStyle = pal.mudDot;
        ctx.beginPath();
        ctx.arc(x + cell / 2, y + cell / 2, cell * 0.12, 0, Math.PI * 2);
        ctx.fill();
      }

      if (rep) {
        const s = rep.state[n];
        if (s === VISITED) {
          const age = rep.visited - 1 - rep.rank[n];
          ctx.fillStyle = age < FRESH_WINDOW ? pal.fresh(age) : pal.visited(rep.rank[n] / Math.max(1, totalVisited));
          box(x, y);
        } else if (s === FRONTIER) {
          ctx.fillStyle = pal.frontier;
          box(x, y);
        }
      }
    }
  }

  // The route: a glowing line through cell centres.
  const count = Math.min(pathReveal, path.length);
  if (count > 1) {
    const at = (n: number): [number, number] => [(n % cols) * cell + cell / 2, Math.floor(n / cols) * cell + cell / 2];
    const trace = () => {
      ctx.beginPath();
      path.slice(0, count).forEach((n, i) => {
        const [px, py] = at(n);
        if (i === 0) ctx.moveTo(px, py);
        else ctx.lineTo(px, py);
      });
    };
    ctx.lineCap = "round";
    ctx.lineJoin = "round";
    ctx.lineWidth = Math.max(3, cell * 0.5);
    ctx.strokeStyle = pal.pathEdge;
    trace();
    ctx.stroke();
    ctx.save();
    ctx.shadowColor = pal.pathGlow;
    ctx.shadowBlur = cell * 0.9;
    ctx.lineWidth = Math.max(2, cell * 0.34);
    ctx.strokeStyle = pal.path;
    trace();
    ctx.stroke();
    ctx.restore();
  }

  // Start and goal markers.
  const marker = (n: number, colour: string, ring: boolean) => {
    const cx = (n % cols) * cell + cell / 2;
    const cy = Math.floor(n / cols) * cell + cell / 2;
    const rad = Math.max(3, cell * 0.38);
    ctx.save();
    ctx.shadowColor = colour;
    ctx.shadowBlur = cell * 0.7;
    ctx.fillStyle = colour;
    ctx.beginPath();
    ctx.arc(cx, cy, rad, 0, Math.PI * 2);
    ctx.fill();
    ctx.restore();
    if (ring) {
      ctx.fillStyle = pal.board;
      ctx.beginPath();
      ctx.arc(cx, cy, rad * 0.42, 0, Math.PI * 2);
      ctx.fill();
    }
  };
  marker(grid.start, pal.start, false);
  marker(grid.goal, pal.goal, true);
}

export function GridCanvas({ grid, result, index, pathReveal, onPaint, maxWidth = 760 }: Props) {
  const theme = useTheme();
  const wrapRef = useRef<HTMLDivElement>(null);
  const canvasRef = useRef<HTMLCanvasElement>(null);
  const painting = useRef(false);
  const lastPainted = useRef(-1);
  const [width, setWidth] = useState(0);

  const rep = useMemo(() => (result ? new Replayer(grid.rows * grid.cols, result.events) : null), [grid, result]);

  useEffect(() => {
    const el = wrapRef.current;
    if (!el) return;
    const observer = new ResizeObserver(([entry]) => setWidth(Math.floor(entry.contentRect.width)));
    observer.observe(el);
    return () => observer.disconnect();
  }, []);

  const cell = width > 0 ? Math.max(3, Math.floor(Math.min(width, maxWidth) / grid.cols)) : 0;

  useEffect(() => {
    const canvas = canvasRef.current;
    if (!canvas || cell === 0) return;
    const dpr = window.devicePixelRatio || 1;
    const w = grid.cols * cell;
    const h = grid.rows * cell;
    if (canvas.width !== Math.round(w * dpr) || canvas.height !== Math.round(h * dpr)) {
      canvas.width = Math.round(w * dpr);
      canvas.height = Math.round(h * dpr);
      canvas.style.width = `${w}px`;
      canvas.style.height = `${h}px`;
    }
    const ctx = canvas.getContext("2d");
    if (!ctx) return;
    ctx.setTransform(dpr, 0, 0, dpr, 0, 0);
    rep?.seek(index);
    drawBoard(ctx, grid, cell, PALETTES[theme], rep, result?.path ?? [], pathReveal, result?.visited ?? 1);
  }, [grid, cell, rep, index, result, pathReveal, theme]);

  const nodeAt = (e: React.PointerEvent<HTMLCanvasElement>): number | null => {
    const rect = e.currentTarget.getBoundingClientRect();
    const c = Math.floor(((e.clientX - rect.left) / rect.width) * grid.cols);
    const r = Math.floor(((e.clientY - rect.top) / rect.height) * grid.rows);
    if (c < 0 || r < 0 || c >= grid.cols || r >= grid.rows) return null;
    return r * grid.cols + c;
  };

  const paint = (e: React.PointerEvent<HTMLCanvasElement>) => {
    const n = nodeAt(e);
    if (n === null || n === lastPainted.current) return;
    lastPainted.current = n;
    onPaint?.(n);
  };

  return (
    <div ref={wrapRef} style={{ width: "100%", display: "grid", placeItems: "center" }}>
      <canvas
        ref={canvasRef}
        className={onPaint ? "editable" : undefined}
        role="img"
        aria-label={`Maze with ${grid.rows} rows and ${grid.cols} columns`}
        onPointerDown={
          onPaint
            ? (e) => {
                painting.current = true;
                lastPainted.current = -1;
                e.currentTarget.setPointerCapture(e.pointerId);
                paint(e);
              }
            : undefined
        }
        onPointerMove={onPaint ? (e) => painting.current && paint(e) : undefined}
        onPointerUp={() => {
          painting.current = false;
        }}
        onPointerCancel={() => {
          painting.current = false;
        }}
      />
    </div>
  );
}
