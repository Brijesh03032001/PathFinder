"use client";

import { useState } from "react";
import { useStatus } from "@/lib/hooks";
import { ChatPanel } from "./ChatPanel";
import { Leaderboard, QuizPanel } from "./QuizPanel";
import { WhatsAppSim } from "./WhatsAppSim";

type Tab = "chat" | "quiz" | "whatsapp";

const TABS: { id: Tab; label: string }[] = [
  { id: "chat", label: "Ask the tutor" },
  { id: "quiz", label: "Quiz" },
  { id: "whatsapp", label: "WhatsApp bot" },
];

export function TutorHub() {
  const [tab, setTab] = useState<Tab>("chat");
  const [boardKey, setBoardKey] = useState(0);
  const status = useStatus();
  const ready = status && status !== "error" ? status : null;

  return (
    <div className="page">
      <div className="page-head">
        <h1>AI Tutor</h1>
        <p>
          Ask questions, test yourself with a quiz graded by the real engine, or chat with the same bot that answers on
          WhatsApp.
        </p>
      </div>

      <div className="tabs" role="tablist" aria-label="Tutor sections">
        {TABS.map((t) => (
          <button key={t.id} type="button" role="tab" aria-selected={tab === t.id} className={tab === t.id ? "on" : undefined} onClick={() => setTab(t.id)}>
            {t.label}
          </button>
        ))}
      </div>

      <div className="tutor-grid">
        <div>
          {tab === "chat" && <ChatPanel />}
          {tab === "quiz" && <QuizPanel onScored={() => setBoardKey((k) => k + 1)} />}
          {tab === "whatsapp" && <WhatsAppSim />}
        </div>

        <div style={{ display: "grid", gap: 16 }}>
          {tab === "quiz" && <Leaderboard refreshKey={boardKey} />}

          {tab === "whatsapp" && (
            <section className="panel">
              <h3>Use it on your phone</h3>
              <ol className="steps">
                <li>
                  <span>Create a Meta developer app and add the WhatsApp product.</span>
                </li>
                <li>
                  <span>
                    Set the webhook to <code>/webhook/whatsapp</code> on your public URL and use your verify token.
                  </span>
                </li>
                <li>
                  <span>Put the access token, phone number id and app secret in the tutor service environment.</span>
                </li>
                <li>
                  <span>Message the number: “route Seattle to Miami”.</span>
                </li>
              </ol>
            </section>
          )}

          <section className="panel">
            <h3>Tutor status</h3>
            {status === null ? (
              <div className="skeleton" style={{ height: 70 }} />
            ) : (
              <div style={{ display: "grid", gap: 10, fontSize: "0.9rem" }}>
                <div className="row">
                  <span className={`dot ${ready?.services.tutor === "ok" ? "ok" : "down"}`} />
                  <span className="grow">Tutor service</span>
                  <span className="hint">{ready?.services.tutor === "ok" ? "online" : "offline"}</span>
                </div>
                <div className="row">
                  <span className={`dot ${ready?.llmConfigured ? "ok" : ""}`} />
                  <span className="grow">AI model</span>
                  <span className="hint">{ready?.llmConfigured ? "connected" : "built-in answers"}</span>
                </div>
                <div className="row">
                  <span className={`dot ${ready?.whatsappConfigured ? "ok" : ""}`} />
                  <span className="grow">WhatsApp number</span>
                  <span className="hint">{ready?.whatsappConfigured ? "connected" : "simulator only"}</span>
                </div>
              </div>
            )}
          </section>
        </div>
      </div>
    </div>
  );
}
