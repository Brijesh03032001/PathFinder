"use client";

import { useState } from "react";
import { api } from "@/lib/api";
import { useReveal } from "@/lib/hooks";
import type { RunResult } from "@/lib/types";
import { Icon } from "./Icon";

interface Explanation {
  text: string;
  source: "llm" | "offline";
}

/** Sends only the run summaries (never the traces) to the PHP tutor and types the answer out. */
export function ExplainPanel({ results }: { results: RunResult[] }) {
  const [state, setState] = useState<{ for: RunResult[]; data: Explanation } | null>(null);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const [question, setQuestion] = useState("");

  const current = state && state.for === results ? state.data : null;
  const shown = useReveal(current?.text.length ?? 0, current !== null, 260);

  const ask = async () => {
    setBusy(true);
    setError("");
    try {
      const summary = results.map(({ algorithm, found, cost, pathLength, visited }) => ({ algorithm, found, cost, pathLength, visited }));
      const data = await api<Explanation>("explain", { results: summary, question });
      setState({ for: results, data });
    } catch (e) {
      setError(e instanceof Error ? e.message : "Something went wrong");
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="card explain">
      <div className="explain-head">
        <h3>AI tutor</h3>
        {current && <span className={`badge ${current.source === "llm" ? "ai" : ""}`}>{current.source === "llm" ? "AI model" : "Built-in analysis"}</span>}
      </div>

      {current ? (
        <p className={shown < current.text.length ? "caret" : undefined}>{current.text.slice(0, shown)}</p>
      ) : (
        <p>Ask why the algorithms behaved differently on this run. The tutor reads the real numbers from the PHP engine.</p>
      )}

      {error && (
        <p className="error" role="alert" style={{ marginTop: 12 }}>
          {error}
        </p>
      )}

      <div className="row" style={{ marginTop: 16 }}>
        <input
          type="text"
          className="grow"
          placeholder="Optional: e.g. Why did Greedy lose?"
          value={question}
          maxLength={200}
          aria-label="Question for the tutor"
          onChange={(e) => setQuestion(e.target.value)}
          onKeyDown={(e) => e.key === "Enter" && !busy && ask()}
        />
        <button type="button" className="btn btn-primary" onClick={ask} disabled={busy}>
          {busy ? <span className="spinner" /> : <Icon name="spark" />}
          Explain
        </button>
      </div>
    </div>
  );
}
