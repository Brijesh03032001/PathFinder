"use client";

import { Fragment, useEffect, useRef, useState } from "react";
import { api, errorMessage } from "@/lib/api";
import { Icon } from "./Icon";

interface Msg {
  from: "me" | "bot";
  text: string;
}

const COMMANDS = [
  "route Seattle to Miami",
  "route Denver to Boston using astar",
  "route Dallas to New Orleans avoiding Houston",
  "explain dijkstra",
  "quiz",
];

/** WhatsApp renders *text* as bold. */
function renderWa(text: string) {
  return text.split(/(\*[^*\n]+\*)/g).map((part, i) =>
    part.length > 2 && part.startsWith("*") && part.endsWith("*") ? <strong key={i}>{part.slice(1, -1)}</strong> : <Fragment key={i}>{part}</Fragment>,
  );
}

export function WhatsAppSim() {
  const [messages, setMessages] = useState<Msg[]>([]);
  const [draft, setDraft] = useState("");
  const [busy, setBusy] = useState(false);
  const user = useRef<string | null>(null);
  const log = useRef<HTMLDivElement>(null);

  useEffect(() => {
    log.current?.scrollTo({ top: log.current.scrollHeight });
  }, [messages, busy]);

  const send = async (text: string) => {
    const message = text.trim();
    if (!message || busy) return;
    user.current ??= `web-${crypto.randomUUID().replace(/-/g, "").slice(0, 16)}`;
    setMessages((m) => [...m, { from: "me", text: message }]);
    setDraft("");
    setBusy(true);
    try {
      const res = await api<{ reply: string }>("bot", { user: user.current, text: message });
      setMessages((m) => [...m, { from: "bot", text: res.reply }]);
    } catch (e) {
      setMessages((m) => [...m, { from: "bot", text: errorMessage(e) }]);
    } finally {
      setBusy(false);
    }
  };

  // Greet the way the real bot does, by sending "help" once.
  const booted = useRef(false);
  useEffect(() => {
    if (booted.current) return;
    booted.current = true;
    void Promise.resolve().then(() => send("help"));
    // eslint-disable-next-line react-hooks/exhaustive-deps
  }, []);

  return (
    <div>
      <div className="phone">
        <div className="phone-screen">
          <div className="wa-head">
            <span className="avatar">PL</span>
            <div>
              <b>PathLab Tutor</b>
              <small>{busy ? "typing…" : "online"}</small>
            </div>
          </div>
          <div className="wa-log" ref={log} aria-live="polite">
            {messages.map((m, i) => (
              <div key={i} className={`wa-msg ${m.from === "me" ? "me" : ""}`}>
                {renderWa(m.text)}
              </div>
            ))}
            {busy && (
              <div className="wa-msg">
                <span className="typing">
                  <i />
                  <i />
                  <i />
                </span>
              </div>
            )}
          </div>
          <form
            className="wa-input"
            onSubmit={(e) => {
              e.preventDefault();
              void send(draft);
            }}
          >
            <input type="text" value={draft} maxLength={500} placeholder="Message" aria-label="Message" onChange={(e) => setDraft(e.target.value)} />
            <button type="submit" className="wa-send" disabled={busy || !draft.trim()} aria-label="Send">
              <Icon name="send" />
            </button>
          </form>
        </div>
      </div>
      <div className="row wrap" style={{ marginTop: 18, justifyContent: "center" }}>
        {COMMANDS.map((c) => (
          <button key={c} type="button" className="chip" onClick={() => send(c)} disabled={busy}>
            {c}
          </button>
        ))}
      </div>
    </div>
  );
}
