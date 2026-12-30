"use client";

import { useEffect, useRef, useState, type CSSProperties } from "react";
import { api, errorMessage } from "@/lib/api";
import { useStored } from "@/lib/hooks";
import { Icon } from "./Icon";

interface Question {
  id: string;
  prompt: string;
  options: string[];
}

interface Verdict {
  correct: boolean;
  correctIndex: number;
  explanation: string;
  scored: boolean;
}

interface Row {
  player: string;
  correct: number;
  answered: number;
}

const NAME_OK = /^[A-Za-z0-9_ -]{2,20}$/;

export function Leaderboard({ refreshKey }: { refreshKey: number }) {
  const [rows, setRows] = useState<Row[] | null>(null);
  useEffect(() => {
    let alive = true;
    api<{ leaderboard: Row[] }>("leaderboard")
      .then((r) => alive && setRows(r.leaderboard))
      .catch(() => alive && setRows([]));
    return () => {
      alive = false;
    };
  }, [refreshKey]);

  return (
    <section className="panel">
      <h3>Leaderboard</h3>
      {rows === null ? (
        <div className="skeleton" style={{ height: 120 }} />
      ) : rows.length === 0 ? (
        <p className="hint">No scores yet. Answer a question with a player name to be first.</p>
      ) : (
        rows.map((r, i) => (
          <div className="board-row" key={r.player} style={{ animation: `fadeUp .4s ${i * 60}ms both` } as CSSProperties}>
            <span className="rank">{i + 1}</span>
            <span>{r.player}</span>
            <span className="score">
              {r.correct}/{r.answered}
            </span>
          </div>
        ))
      )}
    </section>
  );
}

export function QuizPanel({ onScored }: { onScored: () => void }) {
  const [player, setPlayer] = useStored("pathlab-player");
  const [question, setQuestion] = useState<Question | null>(null);
  const [picked, setPicked] = useState<number | null>(null);
  const [verdict, setVerdict] = useState<Verdict | null>(null);
  const [streak, setStreak] = useState(0);
  const [busy, setBusy] = useState(false);
  const [error, setError] = useState("");
  const booted = useRef(false);

  const next = async () => {
    setBusy(true);
    setError("");
    try {
      setQuestion(await api<Question>("quiz"));
      setPicked(null);
      setVerdict(null);
    } catch (e) {
      setError(errorMessage(e));
    } finally {
      setBusy(false);
    }
  };

  useEffect(() => {
    if (booted.current) return;
    booted.current = true;
    void Promise.resolve().then(next);
  }, []);

  const answer = async (choice: number) => {
    if (!question || verdict || busy) return;
    setPicked(choice);
    setBusy(true);
    try {
      const body: Record<string, unknown> = { id: question.id, choice };
      if (NAME_OK.test(player)) body.player = player;
      const v = await api<Verdict>("quiz/answer", body);
      setVerdict(v);
      setStreak((s) => (v.correct ? s + 1 : 0));
      if (v.scored) onScored();
    } catch (e) {
      setError(errorMessage(e));
      setPicked(null);
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="card quiz-card">
      <div className="row wrap" style={{ marginBottom: 20 }}>
        <div className="grow" style={{ minWidth: 180 }}>
          <input
            type="text"
            value={player}
            maxLength={20}
            placeholder="Player name for the leaderboard"
            aria-label="Player name"
            onChange={(e) => setPlayer(e.target.value)}
          />
        </div>
        <span className="badge good" title="Correct answers in a row">
          🔥 Streak {streak}
        </span>
      </div>
      {player && !NAME_OK.test(player) && <p className="hint">Use 2 to 20 letters, digits, spaces, - or _ to be scored.</p>}

      {error && (
        <p className="error" role="alert">
          {error}
        </p>
      )}

      {!question ? (
        <div className="skeleton" style={{ height: 260 }} />
      ) : (
        <div key={question.id}>
          <div className="quiz-q">{question.prompt}</div>
          {question.options.map((o, i) => {
            const state = verdict ? (i === verdict.correctIndex ? "right" : i === picked ? "wrong" : "dim") : "";
            return (
              <button
                key={i}
                type="button"
                className={`opt ${state}`}
                style={{ "--i": i } as CSSProperties}
                disabled={!!verdict || busy}
                onClick={() => answer(i)}
              >
                <span className="letter">{String.fromCharCode(65 + i)}</span>
                {o}
              </button>
            );
          })}
          {verdict && (
            <div className="verdict">
              <b className={verdict.correct ? "good" : "bad"}>{verdict.correct ? "Correct!" : "Not quite."}</b> {verdict.explanation}
              {!verdict.scored && NAME_OK.test(player) && <p className="hint">Already scored for this question.</p>}
            </div>
          )}
          <div className="row" style={{ marginTop: 18 }}>
            <button type="button" className="btn btn-primary" onClick={next} disabled={busy}>
              {busy && !verdict ? <span className="spinner" /> : <Icon name="forward" />}
              {verdict ? "Next question" : "Skip"}
            </button>
          </div>
        </div>
      )}
    </div>
  );
}
