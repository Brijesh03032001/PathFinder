"use client";

import { useEffect, useMemo, useRef, useState, type CSSProperties } from "react";
import { api, errorMessage } from "@/lib/api";
import { ALGOS } from "@/lib/algos";
import { usePlayback, useProgress, useReveal } from "@/lib/hooks";
import { Replayer, FRONTIER, VISITED } from "@/lib/replay";
import type { AlgoId, City, Road, RunResult } from "@/lib/types";
import { BORDER_PATH, LAND_PATH, MAP_H, MAP_W, OUTLINE_PATH, pointAlong, polylineLength, project, type Pt } from "@/lib/usmap";
import { AlgoChips } from "./AlgoChips";
import { ExplainPanel } from "./ExplainPanel";
import { Icon } from "./Icon";
import { PlaybackBar } from "./PlaybackBar";
import { StatsTable } from "./StatsTable";

interface MapData {
  cities: City[];
  roads: Road[];
}

const PRESETS: { label: string; from: string; to: string; blocked: string[] }[] = [
  { label: "Seattle → Miami", from: "sea", to: "mia", blocked: [] },
  { label: "Boston → San Diego", from: "bos", to: "san", blocked: [] },
  { label: "Dallas → New Orleans, Houston closed", from: "dal", to: "msy", blocked: ["hou"] },
  { label: "Chicago → Atlanta", from: "chi", to: "atl", blocked: [] },
];

const easeInOut = (t: number) => (t < 0.5 ? 2 * t * t : 1 - Math.pow(-2 * t + 2, 2) / 2);

function Car({ x, y, angle }: { x: number; y: number; angle: number }) {
  // Flip vertically when heading west so the roof never ends up upside down.
  const flip = Math.abs(angle) > 90 ? -1 : 1;
  return (
    <g transform={`translate(${x} ${y}) rotate(${angle}) scale(1 ${flip})`} style={{ filter: "drop-shadow(0 3px 4px rgba(0,0,0,.45))" }}>
      <rect x="-13" y="-7.5" width="26" height="15" rx="6" fill="#6366f1" stroke="#fff" strokeWidth="1.4" />
      <rect x="-3" y="-5.6" width="9" height="11.2" rx="3" fill="#bae6fd" />
      <rect x="8" y="-6" width="3.2" height="3.2" rx="1" fill="#fde68a" />
      <rect x="8" y="2.8" width="3.2" height="3.2" rx="1" fill="#fde68a" />
      <circle cx="-8" cy="-8" r="2.6" fill="#111827" />
      <circle cx="-8" cy="8" r="2.6" fill="#111827" />
      <circle cx="7" cy="-8" r="2.6" fill="#111827" />
      <circle cx="7" cy="8" r="2.6" fill="#111827" />
    </g>
  );
}

export function RoadTrip() {
  const [data, setData] = useState<MapData | null>(null);
  const [from, setFrom] = useState("sea");
  const [to, setTo] = useState("mia");
  const [blocked, setBlocked] = useState<string[]>([]);
  const [mode, setMode] = useState<"route" | "close">("route");
  const [results, setResults] = useState<RunResult[] | null>(null);
  const [selected, setSelected] = useState<AlgoId>("astar");
  const [hover, setHover] = useState<string | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const nextPick = useRef<"from" | "to">("from");

  const booted = useRef(false);
  useEffect(() => {
    if (booted.current) return;
    booted.current = true;
    api<MapData>("map")
      .then(setData)
      .catch((e) => setError(errorMessage(e)));
  }, []);

  const cities = useMemo(() => data?.cities ?? [], [data]);
  const points = useMemo<Pt[]>(() => cities.map((c) => project(c.lon, c.lat)), [cities]);
  const indexOf = useMemo(() => new Map(cities.map((c, i) => [c.id, i])), [cities]);
  const nameOf = (id: string) => cities[indexOf.get(id) ?? -1]?.name ?? id;
  const sorted = useMemo(() => [...cities].sort((a, b) => a.name.localeCompare(b.name)), [cities]);

  const current = results?.find((r) => r.algorithm === selected);
  const total = current?.events.length ?? 0;
  const pb = usePlayback(total, 14);

  // The search state at this exact frame. Built fresh each frame: the traces are only a few hundred events.
  const snap = useMemo(() => {
    if (!current) return null;
    const r = new Replayer(cities.length, current.events);
    r.seek(pb.index);
    return r;
  }, [current, cities.length, pb.index]);

  const pathPts = useMemo<Pt[]>(() => (current?.found ? current.path.map((n) => points[n]) : []), [current, points]);
  const revealed = useReveal(pathPts.length, pb.finished && !!current?.found, 7);
  const driving = pb.finished && !!current?.found && revealed >= pathPts.length;
  const progress = useProgress(driving, 7500);
  const eased = easeInOut(progress);
  const pathLen = useMemo(() => polylineLength(pathPts), [pathPts]);
  const car = useMemo(() => (driving ? pointAlong(pathPts, pathLen * eased) : null), [driving, pathPts, pathLen, eased]);

  const reset = () => {
    setResults(null);
    pb.reset();
  };

  const toggleCity = (id: string) => {
    if (mode === "close") {
      if (id === from || id === to) return;
      setBlocked((b) => (b.includes(id) ? b.filter((x) => x !== id) : [...b, id]));
      reset();
      return;
    }
    if (blocked.includes(id)) return;
    if (nextPick.current === "from") {
      if (id === to) return;
      setFrom(id);
      nextPick.current = "to";
    } else {
      if (id === from) return;
      setTo(id);
      nextPick.current = "from";
    }
    reset();
  };

  const run = async () => {
    setBusy(true);
    setError("");
    try {
      const res = await api<{ results: RunResult[] }>("map/route", { from, to, blocked, trace: true });
      setResults(res.results);
      pb.restart();
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setBusy(false);
    }
  };

  const preset = (p: (typeof PRESETS)[number]) => {
    setFrom(p.from);
    setTo(p.to);
    setBlocked(p.blocked);
    nextPick.current = "from";
    reset();
  };

  const swap = () => {
    setFrom(to);
    setTo(from);
    reset();
  };

  const pathSet = useMemo(() => new Set(current?.found ? current.path.slice(0, revealed) : []), [current, revealed]);
  const trailPts = car?.upto ?? [];

  return (
    <div className="page">
      <div className="page-head">
        <h1>USA Road Trip</h1>
        <p>
          52 cities joined by 86 highways. Pick a start and end, optionally close a city to force a detour, and watch the
          search spread across the country before the car drives the winning route.
        </p>
      </div>

      <div className="lab">
        <aside className="side">
          <section className="panel">
            <h3>Route</h3>
            <div className="field">
              <label htmlFor="from">From</label>
              <select id="from" value={from} onChange={(e) => { setFrom(e.target.value); reset(); }}>
                {sorted.filter((c) => c.id !== to && !blocked.includes(c.id)).map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name}, {c.state}
                  </option>
                ))}
              </select>
            </div>
            <div className="row" style={{ justifyContent: "center", margin: "-6px 0 8px" }}>
              <button type="button" className="btn btn-sm" onClick={swap} aria-label="Swap start and destination">
                ⇅ Swap
              </button>
            </div>
            <div className="field">
              <label htmlFor="to">To</label>
              <select id="to" value={to} onChange={(e) => { setTo(e.target.value); reset(); }}>
                {sorted.filter((c) => c.id !== from && !blocked.includes(c.id)).map((c) => (
                  <option key={c.id} value={c.id}>
                    {c.name}, {c.state}
                  </option>
                ))}
              </select>
            </div>
            <div className="field">
              <span className="label">Clicking the map</span>
              <div className="seg" role="radiogroup" aria-label="Map click mode">
                <button type="button" role="radio" aria-checked={mode === "route"} className={mode === "route" ? "on" : undefined} onClick={() => setMode("route")}>
                  Pick route
                </button>
                <button type="button" role="radio" aria-checked={mode === "close"} className={mode === "close" ? "on" : undefined} onClick={() => setMode("close")}>
                  Close city
                </button>
              </div>
            </div>
            <div className="field">
              <span className="label">Closed cities</span>
              {blocked.length === 0 ? (
                <span className="hint">None. Switch to “Close city” and click one on the map.</span>
              ) : (
                <div className="closed-list">
                  {blocked.map((id) => (
                    <button
                      key={id}
                      type="button"
                      className="chip on"
                      style={{ "--chip-color": "#f43f5e" } as CSSProperties}
                      onClick={() => {
                        setBlocked((b) => b.filter((x) => x !== id));
                        reset();
                      }}
                      aria-label={`Reopen ${nameOf(id)}`}
                    >
                      {nameOf(id)} ✕
                    </button>
                  ))}
                </div>
              )}
            </div>
            <button type="button" className="btn btn-primary btn-lg" style={{ width: "100%" }} onClick={run} disabled={busy || !data}>
              {busy ? <span className="spinner" /> : <Icon name="route" />}
              {results ? "Drive again" : "Find route"}
            </button>
            {error && (
              <p className="error" role="alert" style={{ marginTop: 12 }}>
                {error}
              </p>
            )}
          </section>

          <section className="panel">
            <h3>Try a scenario</h3>
            <div className="row wrap">
              {PRESETS.map((p) => (
                <button key={p.label} type="button" className="chip" onClick={() => preset(p)}>
                  {p.label}
                </button>
              ))}
            </div>
          </section>

          <section className="panel">
            <h3>Replay algorithm</h3>
            <AlgoChips
              value={selected}
              onChange={(id) => {
                setSelected(id);
                if (results) pb.restart();
              }}
            />
            <p className="hint" style={{ marginTop: 10 }}>
              All five run on every search. Pick one to replay it on the map.
            </p>
          </section>
        </aside>

        <div className="main-col">
          <PlaybackBar
            index={pb.index}
            total={total}
            playing={pb.playing}
            speed={pb.speed}
            disabled={!results}
            onPlay={pb.play}
            onPause={pb.pause}
            onRestart={pb.restart}
            onSeek={pb.seek}
            onSpeed={pb.setSpeed}
          >
            {snap && (
              <>
                <span>
                  visited <b>{snap.visited}</b>
                </span>
                <span>
                  frontier <b>{snap.frontier}</b>
                </span>
              </>
            )}
          </PlaybackBar>

          <div className="card map-card">
            {!data ? (
              <div className="skeleton" style={{ width: "100%", aspectRatio: `${MAP_W} / ${MAP_H}` }} />
            ) : (
              <svg viewBox={`0 0 ${MAP_W} ${MAP_H}`} role="img" aria-label="Map of the United States with highways between 52 cities">
                <path d={LAND_PATH} className="map-land" />
                <path d={BORDER_PATH} className="map-border" />
                <path d={OUTLINE_PATH} className="map-border" style={{ strokeWidth: 1.4 }} />

                {data.roads.map((r) => {
                  const a = points[indexOf.get(r.from) ?? 0];
                  const b = points[indexOf.get(r.to) ?? 0];
                  return <line key={`${r.from}-${r.to}`} className="map-road" x1={a[0]} y1={a[1]} x2={b[0]} y2={b[1]} />;
                })}

                {snap &&
                  cities.map((_, n) => {
                    const p = snap.parent[n];
                    if (snap.state[n] === 0 || p < 0) return null;
                    return (
                      <line
                        key={`e${n}`}
                        className="map-explored"
                        x1={points[p][0]}
                        y1={points[p][1]}
                        x2={points[n][0]}
                        y2={points[n][1]}
                        stroke={snap.state[n] === VISITED ? "var(--accent)" : "var(--accent-2)"}
                        opacity={snap.state[n] === VISITED ? 0.75 : 0.95}
                      />
                    );
                  })}

                {revealed > 1 && (
                  <polyline className="map-path" points={pathPts.slice(0, revealed).map((p) => p.join(",")).join(" ")} />
                )}
                {trailPts.length > 1 && <polyline className="map-trail" points={trailPts.map((p) => p.join(",")).join(" ")} />}

                {cities.map((c, n) => {
                  const [x, y] = points[n];
                  const isFrom = c.id === from;
                  const isTo = c.id === to;
                  const isBlocked = blocked.includes(c.id);
                  const state = snap?.state[n] ?? 0;
                  const onPath = pathSet.has(n);
                  const fill = isFrom ? "#22c55e" : isTo ? "#fb7185" : isBlocked ? "#f43f5e" : onPath ? "var(--gold)" : state === VISITED ? "var(--accent)" : state === FRONTIER ? "var(--accent-2)" : "var(--text-2)";
                  const showLabel = isFrom || isTo || hover === c.id || isBlocked;
                  return (
                    <g
                      key={c.id}
                      className="city"
                      onClick={() => toggleCity(c.id)}
                      onMouseEnter={() => setHover(c.id)}
                      onMouseLeave={() => setHover(null)}
                      role="button"
                      tabIndex={0}
                      aria-label={`${c.name}, ${c.state}`}
                      onKeyDown={(e) => (e.key === "Enter" || e.key === " ") && toggleCity(c.id)}
                    >
                      <circle cx={x} cy={y} r="13" fill="transparent" />
                      {state === FRONTIER && <circle className="ping" cx={x} cy={y} r="5" />}
                      <circle className="base" cx={x} cy={y} r={isFrom || isTo ? 8 : state ? 5.2 : 4} fill={fill} stroke="var(--bg)" strokeWidth="1.6" />
                      {isBlocked && (
                        <path d={`M${x - 5} ${y - 5} L${x + 5} ${y + 5} M${x + 5} ${y - 5} L${x - 5} ${y + 5}`} stroke="#fff" strokeWidth="2.2" strokeLinecap="round" />
                      )}
                      {showLabel && (
                        <text className="city-label" x={x} y={y - 13} textAnchor="middle">
                          {c.name}
                        </text>
                      )}
                    </g>
                  );
                })}

                {car && <Car x={car.x} y={car.y} angle={car.angle} />}
              </svg>
            )}

            {current && pb.finished && (
              <div className="hud" role="status">
                <div className="route-title">
                  {nameOf(from)} → {nameOf(to)}
                </div>
                {current.found ? (
                  <>
                    <div className="odo">
                      {Math.round((current.miles ?? 0) * eased).toLocaleString()}
                      <small>mi</small>
                    </div>
                    <div className="hint">
                      {((current.driveHours ?? 0) * eased).toFixed(1)} h at 62 mph · {Math.max(0, current.path.length - 1)} hops
                    </div>
                    <div className="meter">
                      <i style={{ width: `${progress * 100}%` }} />
                    </div>
                  </>
                ) : (
                  <p className="hint" style={{ marginTop: 6 }}>
                    No route. The closed cities cut the road network in two.
                  </p>
                )}
              </div>
            )}
          </div>

          {results && <StatsTable results={results} selected={selected} unit=" mi" onSelect={(id) => { setSelected(id); pb.restart(); }} />}
          {results && <ExplainPanel results={results} />}
          {!results && (
            <div className="card empty">
              <p>
                Choose a route and press <b>Find route</b>. Tip: try “Dallas → New Orleans, Houston closed” to see a detour.
              </p>
              <p className="hint" style={{ marginTop: 8 }}>
                Algorithms available: {ALGOS.map((a) => a.label).join(", ")}.
              </p>
            </div>
          )}
        </div>
      </div>
    </div>
  );
}
