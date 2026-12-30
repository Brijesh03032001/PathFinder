"use client";

import { useEffect, useState, type CSSProperties } from "react";
import { api } from "@/lib/api";
import { ALGO_BY_ID } from "@/lib/algos";
import { useCountUp, useStatus } from "@/lib/hooks";
import type { RunStat } from "@/lib/types";
import { Leaderboard } from "./QuizPanel";

const SERVICES: { key: "gateway" | "pathfinder" | "tutor" | "database"; label: string; detail: string }[] = [
  { key: "gateway", label: "Gateway", detail: "PHP · rate limit + cache" },
  { key: "pathfinder", label: "Pathfinder", detail: "PHP · algorithm engine" },
  { key: "tutor", label: "Tutor", detail: "PHP · AI + WhatsApp" },
  { key: "database", label: "Database", detail: "MySQL 8" },
];

function Num({ value, decimals = 0 }: { value: number; decimals?: number }) {
  const v = useCountUp(value);
  return <>{v.toLocaleString(undefined, { minimumFractionDigits: decimals, maximumFractionDigits: decimals })}</>;
}

function StatBars({ title, rows, field, format }: { title: string; rows: RunStat[]; field: "avgVisited" | "avgCost" | "runs"; format: (n: number) => string }) {
  const max = Math.max(1, ...rows.map((r) => r[field]));
  return (
    <section className="panel">
      <h3>{title}</h3>
      <div style={{ display: "grid", gap: 14 }}>
        {rows.map((r) => {
          const meta = ALGO_BY_ID[r.algorithm];
          return (
            <div key={r.algorithm}>
              <div className="row" style={{ justifyContent: "space-between", fontSize: "0.88rem", marginBottom: 6 }}>
                <span className="algo-name">
                  <span className="swatch" style={{ "--chip-color": meta?.color } as CSSProperties} />
                  {meta?.label ?? r.algorithm}
                </span>
                <span className="mono">{format(r[field])}</span>
              </div>
              <div className="bar" style={{ "--c": meta?.color, "--w": `${(r[field] / max) * 100}%` } as CSSProperties}>
                <i />
              </div>
            </div>
          );
        })}
      </div>
    </section>
  );
}

export function Dashboard() {
  const status = useStatus();
  const [stats, setStats] = useState<RunStat[] | null | "error">(null);
  const [kind, setKind] = useState<"grid" | "map">("grid");

  useEffect(() => {
    let alive = true;
    api<{ stats: RunStat[] }>("stats")
      .then((r) => alive && setStats(r.stats))
      .catch(() => alive && setStats("error"));
    return () => {
      alive = false;
    };
  }, []);

  const rows = Array.isArray(stats) ? stats.filter((s) => s.kind === kind) : [];
  const totalRuns = Array.isArray(stats) ? stats.reduce((n, s) => n + s.runs, 0) : 0;

  return (
    <div className="page">
      <div className="page-head">
        <h1>Dashboard</h1>
        <p>Live health of the PHP services and real statistics from every algorithm run stored in MySQL.</p>
      </div>

      <div className="stat-grid">
        {SERVICES.map((s, i) => {
          const value = status && status !== "error" ? status.services[s.key] : status === "error" ? "down" : null;
          return (
            <div key={s.key} className="card stat" style={{ "--i": i } as CSSProperties}>
              <div className="k">
                <span className={`dot ${value === "ok" ? "ok" : value ? "down" : ""}`} />
                {s.label}
              </div>
              <div className={`v ${value === "ok" ? "good" : value ? "bad" : ""}`}>{value === null ? "…" : value === "ok" ? "Online" : "Offline"}</div>
              <div className="hint">{s.detail}</div>
            </div>
          );
        })}
        <div className="card stat" style={{ "--i": 4 } as CSSProperties}>
          <div className="k">Runs recorded</div>
          <div className="v">
            <Num value={totalRuns} />
          </div>
          <div className="hint">across all algorithms</div>
        </div>
      </div>

      <div className="row" style={{ marginBottom: 16 }}>
        <div className="seg" role="radiogroup" aria-label="Run type" style={{ width: 260 }}>
          <button type="button" role="radio" aria-checked={kind === "grid"} className={kind === "grid" ? "on" : undefined} onClick={() => setKind("grid")}>
            Maze runs
          </button>
          <button type="button" role="radio" aria-checked={kind === "map"} className={kind === "map" ? "on" : undefined} onClick={() => setKind("map")}>
            Road-trip runs
          </button>
        </div>
      </div>

      {stats === null ? (
        <div className="skeleton" style={{ height: 240 }} />
      ) : stats === "error" ? (
        <div className="card empty">Statistics are unavailable. The database may be offline.</div>
      ) : rows.length === 0 ? (
        <div className="card empty">
          <p>No {kind === "grid" ? "maze" : "road-trip"} runs yet.</p>
          <p className="hint" style={{ marginTop: 6 }}>
            Run an algorithm in the {kind === "grid" ? "Maze Lab" : "Road Trip"} and the numbers appear here.
          </p>
        </div>
      ) : (
        <div className="two-col">
          <StatBars title="Average nodes visited" rows={rows} field="avgVisited" format={(n) => n.toLocaleString()} />
          <StatBars title="Average path cost" rows={rows} field="avgCost" format={(n) => n.toLocaleString()} />
        </div>
      )}

      <div style={{ marginTop: 20 }}>
        <Leaderboard refreshKey={0} />
      </div>
    </div>
  );
}
