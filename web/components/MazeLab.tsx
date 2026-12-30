"use client";

import { useEffect, useMemo, useRef, useState, type CSSProperties } from "react";
import { api, errorMessage } from "@/lib/api";
import { ALGOS, ALGO_BY_ID } from "@/lib/algos";
import { usePlayback, useReveal } from "@/lib/hooks";
import { visitedPrefix } from "@/lib/replay";
import type { AlgoId, Grid, MazeResponse, RunResult } from "@/lib/types";
import { AlgoChips } from "./AlgoChips";
import { ExplainPanel } from "./ExplainPanel";
import { GridCanvas } from "./GridCanvas";
import { Icon } from "./Icon";
import { PlaybackBar } from "./PlaybackBar";
import { Slider } from "./Slider";
import { StatsTable, bestAlgorithm } from "./StatsTable";

type Tool = "wall" | "open" | "mud" | "start" | "goal";

const GENERATORS = [
  { id: "backtracker", label: "Backtracker" },
  { id: "prim", label: "Prim" },
  { id: "kruskal", label: "Kruskal" },
];

const TOOLS: { id: Tool; label: string }[] = [
  { id: "wall", label: "Wall" },
  { id: "open", label: "Erase" },
  { id: "mud", label: "Mud" },
  { id: "start", label: "Start" },
  { id: "goal", label: "Goal" },
];

const LEGEND: [string, string][] = [
  ["#22c55e", "Start"],
  ["#fb7185", "Goal"],
  ["#22d3ee", "Frontier"],
  ["#6c63e8", "Visited"],
  ["#fbbf24", "Path"],
  ["#8a6a38", "Mud (costs 5)"],
];

function RaceTile({ grid, result, index, isBest }: { grid: Grid; result: RunResult; index: number; isBest: boolean }) {
  const meta = ALGO_BY_ID[result.algorithm];
  const prefix = useMemo(() => visitedPrefix(result.events), [result.events]);
  const done = index >= result.events.length;
  const reveal = useReveal(result.path.length, done, 160);
  const visited = prefix[Math.min(index, result.events.length)] ?? 0;

  return (
    <div className={`card tile${done && isBest ? " winner" : ""}`}>
      <div className="tile-head">
        <span className="algo-name">
          <span className="swatch" style={{ "--chip-color": meta.color } as CSSProperties} />
          {meta.label}
        </span>
        {done ? (
          <span className={`badge ${result.found ? "good" : "bad"}`}>
            {result.found ? (isBest ? "Winner" : "Done") : "No path"}
          </span>
        ) : (
          <span className="badge">searching</span>
        )}
      </div>
      <GridCanvas grid={grid} result={result} index={index} pathReveal={reveal} />
      <div className="tile-foot">
        <span>
          visited <b>{visited.toLocaleString()}</b>
        </span>
        <span>
          cost <b>{result.found ? Number(result.cost.toFixed(1)) : "–"}</b>
        </span>
      </div>
    </div>
  );
}

export function MazeLab() {
  const [generator, setGenerator] = useState("backtracker");
  const [size, setSize] = useState(31);
  const [loops, setLoops] = useState(0.12);
  const [mud, setMud] = useState(0.08);
  const [seed, setSeed] = useState(7);

  const [grid, setGrid] = useState<Grid | null>(null);
  const [results, setResults] = useState<RunResult[] | null>(null);
  const [selected, setSelected] = useState<AlgoId>("astar");
  const [race, setRace] = useState(false);
  const [tool, setTool] = useState<Tool>("wall");
  const [busy, setBusy] = useState<"" | "gen" | "run">("");
  const [error, setError] = useState("");

  const current = results?.find((r) => r.algorithm === selected);
  const total = race ? Math.max(0, ...(results ?? []).map((r) => r.events.length)) : (current?.events.length ?? 0);
  const pb = usePlayback(total);
  const reveal = useReveal(current?.path.length ?? 0, pb.finished && !race, 150);
  const prefix = useMemo(() => (current ? visitedPrefix(current.events) : null), [current]);
  const best = results ? bestAlgorithm(results) : null;

  const generate = async (seedToUse: number) => {
    setBusy("gen");
    setError("");
    try {
      const m = await api<MazeResponse>("maze/generate", { rows: size, cols: size, generator, loops, mud, seed: seedToUse });
      setGrid({ rows: m.rows, cols: m.cols, cells: m.cells, start: m.start, goal: m.goal });
      setSeed(m.seed);
      setResults(null);
      pb.reset();
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setBusy("");
    }
  };

  // First maze on load. The ref guards against React running the effect twice in development.
  const booted = useRef(false);
  useEffect(() => {
    if (booted.current) return;
    booted.current = true;
    void Promise.resolve().then(() => generate(seed));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  const rollSeed = () => {
    const next = Math.floor(Math.random() * 999_999) + 1;
    setSeed(next);
    void generate(next);
  };

  const run = async () => {
    if (!grid) return;
    setBusy("run");
    setError("");
    try {
      const data = await api<{ results: RunResult[] }>("grid/solve", {
        rows: grid.rows,
        cols: grid.cols,
        cells: grid.cells,
        start: grid.start,
        goal: grid.goal,
        algorithms: ALGOS.map((a) => a.id),
        trace: true,
      });
      setResults(data.results);
      pb.restart();
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setBusy("");
    }
  };

  const paint = (node: number) => {
    if (!grid) return;
    const cells = grid.cells.slice();
    let { start, goal } = grid;
    if (tool === "start" || tool === "goal") {
      if (cells[node] === 1 || node === (tool === "start" ? goal : start)) return;
      if (tool === "start") start = node;
      else goal = node;
    } else {
      const value = tool === "wall" ? 1 : tool === "mud" ? 2 : 0;
      if (node === start || node === goal || cells[node] === value) return;
      cells[node] = value;
    }
    setGrid({ ...grid, cells, start, goal });
    setResults(null);
    pb.reset();
  };

  return (
    <div className="page">
      <div className="page-head">
        <h1>Maze Lab</h1>
        <p>
          Generate a maze with PHP, edit it by hand, then watch each algorithm search it. Every frame you see is replayed
          from the trace the PHP engine recorded.
        </p>
      </div>

      <div className="lab">
        <aside className="side">
          <section className="panel">
            <h3>Generate</h3>
            <div className="field">
              <span className="label">Algorithm</span>
              <div className="seg" role="radiogroup" aria-label="Maze generator">
                {GENERATORS.map((g) => (
                  <button
                    key={g.id}
                    type="button"
                    role="radio"
                    aria-checked={generator === g.id}
                    className={generator === g.id ? "on" : undefined}
                    onClick={() => setGenerator(g.id)}
                  >
                    {g.label}
                  </button>
                ))}
              </div>
            </div>
            <Slider label="Size" value={size} min={11} max={61} step={2} format={(v) => `${v} × ${v}`} onChange={setSize} />
            <Slider label="Loops" value={loops} min={0} max={0.6} step={0.02} format={(v) => `${Math.round(v * 100)}%`} onChange={setLoops} />
            <Slider label="Mud" value={mud} min={0} max={0.4} step={0.02} format={(v) => `${Math.round(v * 100)}%`} onChange={setMud} />
            <div className="field">
              <label htmlFor="seed">Seed</label>
              <div className="row">
                <input
                  id="seed"
                  type="number"
                  min={0}
                  value={seed}
                  onChange={(e) => setSeed(Math.max(0, Math.floor(Number(e.target.value) || 0)))}
                />
                <button type="button" className="btn btn-icon" onClick={rollSeed} disabled={busy !== ""} aria-label="Random seed" title="Random maze">
                  <Icon name="dice" />
                </button>
              </div>
            </div>
            <button type="button" className="btn" style={{ width: "100%" }} onClick={() => generate(seed)} disabled={busy !== ""}>
              {busy === "gen" ? <span className="spinner" /> : <Icon name="wand" />}
              Generate maze
            </button>
            <p className="hint" style={{ marginTop: 10 }}>
              With 0% loops the maze has exactly one route, so every algorithm finds the same path. Add loops to see them differ.
            </p>
          </section>

          <section className="panel">
            <h3>Draw</h3>
            <div className="seg" role="radiogroup" aria-label="Drawing tool">
              {TOOLS.map((t) => (
                <button
                  key={t.id}
                  type="button"
                  role="radio"
                  aria-checked={tool === t.id}
                  className={tool === t.id ? "on" : undefined}
                  onClick={() => setTool(t.id)}
                >
                  {t.label}
                </button>
              ))}
            </div>
            <p className="hint" style={{ marginTop: 10 }}>
              Click or drag on the board. Walls block, mud costs 5 to cross, and Start/Goal move the endpoints.
            </p>
          </section>

          <section className="panel">
            <h3>Visualize</h3>
            <div className="field">
              <span className="label">View</span>
              <div className="seg" role="radiogroup" aria-label="View mode">
                <button type="button" role="radio" aria-checked={!race} className={!race ? "on" : undefined} onClick={() => setRace(false)}>
                  Single
                </button>
                <button type="button" role="radio" aria-checked={race} className={race ? "on" : undefined} onClick={() => setRace(true)}>
                  Race all 5
                </button>
              </div>
            </div>
            {!race && (
              <div className="field">
                <span className="label">Algorithm</span>
                <AlgoChips value={selected} onChange={setSelected} />
              </div>
            )}
            <button type="button" className="btn btn-primary btn-lg" style={{ width: "100%" }} onClick={run} disabled={!grid || busy !== ""}>
              {busy === "run" ? <span className="spinner" /> : <Icon name="play" />}
              {results ? "Run again" : "Visualize"}
            </button>
            {error && (
              <p className="error" role="alert" style={{ marginTop: 12 }}>
                {error}
              </p>
            )}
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
            {!race && prefix && (
              <>
                <span>
                  visited <b>{(prefix[Math.min(pb.index, prefix.length - 1)] ?? 0).toLocaleString()}</b>
                </span>
                <span>
                  step{" "}
                  <b>
                    {pb.index}/{total}
                  </b>
                </span>
              </>
            )}
          </PlaybackBar>

          {!grid ? (
            <div className="card canvas-wrap">
              <div className="skeleton" style={{ width: "100%", aspectRatio: "1", maxWidth: 560 }} />
            </div>
          ) : race && results ? (
            <div className="race">
              {results.map((r) => (
                <RaceTile key={r.algorithm} grid={grid} result={r} index={pb.index} isBest={best === r.algorithm} />
              ))}
            </div>
          ) : (
            <div className="card canvas-wrap">
              <GridCanvas grid={grid} result={current} index={pb.index} pathReveal={reveal} onPaint={paint} />
            </div>
          )}

          <div className="legend">
            {LEGEND.map(([c, label]) => (
              <span key={label}>
                <i style={{ "--c": c } as CSSProperties} />
                {label}
              </span>
            ))}
          </div>

          {results && <StatsTable results={results} selected={race ? undefined : selected} onSelect={(id) => { setSelected(id); setRace(false); pb.restart(); }} />}
          {results && <ExplainPanel results={results} />}
        </div>
      </div>
    </div>
  );
}
