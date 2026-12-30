"use client";

import { useEffect, useRef, useState } from "react";
import { api, errorMessage } from "@/lib/api";
import { Icon } from "./Icon";

interface Msg {
  from: "me" | "bot";
  text: string;
  source?: "llm" | "offline";
}

const SUGGESTIONS = [
  "What is A* and why is it faster than Dijkstra?",
  "BFS vs DFS: when would I pick each?",
  "How does Kruskal build a maze?",
  "Why can Greedy return a bad path?",
];

export function ChatPanel() {
  const [messages, setMessages] = useState<Msg[]>([
    { from: "bot", text: "Hi! I'm the PathLab tutor. Ask me anything about pathfinding algorithms and the data structures behind them." },
  ]);
  const [draft, setDraft] = useState("");
  const [busy, setBusy] = useState(false);
  const session = useRef<string | null>(null);
  const log = useRef<HTMLDivElement>(null);

  useEffect(() => {
    log.current?.scrollTo({ top: log.current.scrollHeight });
  }, [messages, busy]);

  const send = async (text: string) => {
    const message = text.trim();
    if (!message || busy) return;
    session.current ??= `web-${crypto.randomUUID()}`;
    setMessages((m) => [...m, { from: "me", text: message }]);
    setDraft("");
    setBusy(true);
    try {
      const res = await api<{ text: string; source: "llm" | "offline" }>("chat", { sessionId: session.current, message });
      setMessages((m) => [...m, { from: "bot", text: res.text, source: res.source }]);
    } catch (e) {
      setMessages((m) => [...m, { from: "bot", text: errorMessage(e) }]);
    } finally {
      setBusy(false);
    }
  };

  return (
    <div className="card chat">
      <div className="chat-log" ref={log} aria-live="polite">
        {messages.map((m, i) => (
          <div key={i} className={`msg ${m.from}`}>
            <span className="avatar">{m.from === "bot" ? "AI" : "You"}</span>
            <div>
              <div className="bubble">{m.text}</div>
              {m.source && (
                <span className={`badge ${m.source === "llm" ? "ai" : ""}`} style={{ marginTop: 6 }}>
                  {m.source === "llm" ? "AI model" : "Offline answer"}
                </span>
              )}
            </div>
          </div>
        ))}
        {busy && (
          <div className="msg bot">
            <span className="avatar">AI</span>
            <div className="bubble">
              <span className="typing" aria-label="Tutor is typing">
                <i />
                <i />
                <i />
              </span>
            </div>
          </div>
        )}
      </div>

      {messages.length <= 1 && (
        <div className="suggest">
          {SUGGESTIONS.map((s) => (
            <button key={s} type="button" className="chip" onClick={() => send(s)}>
              {s}
            </button>
          ))}
        </div>
      )}

      <form
        className="chat-input"
        onSubmit={(e) => {
          e.preventDefault();
          void send(draft);
        }}
      >
        <input
          type="text"
          value={draft}
          maxLength={500}
          placeholder="Ask about BFS, A*, heaps, mazes…"
          aria-label="Message"
          onChange={(e) => setDraft(e.target.value)}
        />
        <button type="submit" className="btn btn-primary" disabled={busy || !draft.trim()}>
          <Icon name="send" /> Send
        </button>
      </form>
    </div>
  );
}
