"use client";

import type { CSSProperties } from "react";
import { ALGO_BY_ID } from "@/lib/algos";
import type { AlgoId, RunResult } from "@/lib/types";

interface Props {
  results: RunResult[];
  selected?: AlgoId;
  onSelect?: (id: AlgoId) => void;
  unit?: string;
}

/** Cheapest path wins. Among equally cheap paths, the one that visited the fewest nodes wins. */
export function bestAlgorithm(results: RunResult[]): AlgoId | null {
  const found = results.filter((r) => r.found);
  if (found.length === 0) return null;
  const cheapest = Math.min(...found.map((r) => r.cost));
  const ties = found.filter((r) => Math.abs(r.cost - cheapest) < 1e-6);
  return ties.reduce((a, b) => (b.visited < a.visited ? b : a)).algorithm;
}

export function StatsTable({ results, selected, onSelect, unit = "" }: Props) {
  const best = bestAlgorithm(results);
  const maxVisited = Math.max(1, ...results.map((r) => r.visited));
  const cheapest = Math.min(...results.filter((r) => r.found).map((r) => r.cost));

  return (
    <div className="card table-wrap">
      <table className="results">
        <thead>
          <tr>
            <th>Algorithm</th>
            <th>Result</th>
            <th>Path cost</th>
            <th>Steps</th>
            <th>Nodes visited</th>
            <th>Peak frontier</th>
            <th>PHP time</th>
          </tr>
        </thead>
        <tbody>
          {results.map((r, i) => {
            const meta = ALGO_BY_ID[r.algorithm];
            const optimal = r.found && Math.abs(r.cost - cheapest) < 1e-6;
            return (
              <tr
                key={r.algorithm}
                className={selected === r.algorithm ? "sel" : undefined}
                style={{ "--i": i } as CSSProperties}
                onClick={() => onSelect?.(r.algorithm)}
              >
                <td>
                  <div className="algo-name">
                    <span className="swatch" style={{ "--chip-color": meta.color } as CSSProperties} />
                    {meta.label}
                    {best === r.algorithm && <span className="badge good">Best</span>}
                  </div>
                </td>
                <td>
                  {r.found ? (
                    <span className={`badge ${optimal ? "good" : ""}`}>{optimal ? "Optimal" : "Found"}</span>
                  ) : (
                    <span className="badge bad">No path</span>
                  )}
                </td>
                <td className="mono">{r.found ? `${Number(r.cost.toFixed(1)).toLocaleString()}${unit}` : "–"}</td>
                <td className="mono">{r.found ? r.pathLength : "–"}</td>
                <td>
                  <div className="cell-bar">
                    <span className="mono">{r.visited.toLocaleString()}</span>
                    <div className="bar" style={{ "--c": meta.color, "--w": `${(r.visited / maxVisited) * 100}%` } as CSSProperties}>
                      <i />
                    </div>
                  </div>
                </td>
                <td className="mono">{r.maxFrontier.toLocaleString()}</td>
                <td className="mono">{r.durationMs.toFixed(2)} ms</td>
              </tr>
            );
          })}
        </tbody>
      </table>
    </div>
  );
}
