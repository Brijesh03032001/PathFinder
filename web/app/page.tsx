import Link from "next/link";
import type { CSSProperties } from "react";
import { Icon, type IconName } from "@/components/Icon";

// 5x5 demo maze. Rows of 5: # wall, . open. The golden route below never crosses a wall.
const MAZE = ["..#.#", "....#", "...#.", "##...", "###.."];
const ROUTE = "M30 30 L30 150 L90 150 L90 90 L150 90 L150 210 L210 210 L210 270 L270 270";

const FEATURES: { href: string; icon: IconName; title: string; body: string; c1: string; c2: string }[] = [
  {
    href: "/maze",
    icon: "maze",
    title: "Maze Lab",
    body: "Generate mazes three ways, draw your own walls and mud, then race all five algorithms side by side and watch the frontier spread.",
    c1: "#6366f1",
    c2: "#22d3ee",
  },
  {
    href: "/roadtrip",
    icon: "map",
    title: "USA Road Trip",
    body: "Pick two cities on a real US map, close a city to force a detour, and watch a car drive the route the algorithm found.",
    c1: "#f59e0b",
    c2: "#f43f5e",
  },
  {
    href: "/tutor",
    icon: "bot",
    title: "AI Tutor + WhatsApp",
    body: "Ask why A* beat Dijkstra, take a quiz graded by the real engine, or chat with the same bot on WhatsApp.",
    c1: "#10b981",
    c2: "#0ea5e9",
  },
];

const STACK = ["PHP 8.3", "Slim 4", "MySQL 8", "Redis", "Docker", "Next.js 16", "TypeScript", "WhatsApp Cloud API", "PHPUnit", "PHPStan L8"];

export default function Home() {
  return (
    <div className="page">
      <section className="hero">
        <div>
          <span className="eyebrow">
            <b>NEW</b> Algorithms you can watch think
          </span>
          <h1>
            See how <span className="gradient-text">pathfinding</span> really works.
          </h1>
          <p className="lead">
            PathLab runs BFS, DFS, Dijkstra, A* and Greedy search on mazes and the United States road network. The engine
            is PHP, the animation is live, and an AI tutor explains every result.
          </p>
          <div className="cta">
            <Link href="/maze" className="btn btn-primary btn-lg">
              Open the Maze Lab <Icon name="arrow" />
            </Link>
            <Link href="/roadtrip" className="btn btn-lg">
              Plan a road trip
            </Link>
          </div>
          <div className="hero-stats">
            <div>
              <b>5</b>
              <span>algorithms</span>
            </div>
            <div>
              <b>52</b>
              <span>US cities, 86 highways</span>
            </div>
            <div>
              <b>3</b>
              <span>PHP microservices</span>
            </div>
          </div>
        </div>

        <div className="card viz" aria-hidden="true">
          <svg viewBox="0 0 300 300">
            {MAZE.flatMap((row, r) =>
              [...row].map((ch, c) =>
                ch === "#" ? (
                  <rect key={`${r}${c}`} className="wallc" x={c * 60 + 3} y={r * 60 + 3} width="54" height="54" rx="11" />
                ) : (
                  <g key={`${r}${c}`}>
                    <rect className="cellc" x={c * 60 + 3} y={r * 60 + 3} width="54" height="54" rx="11" />
                    <rect
                      className="wave"
                      x={c * 60 + 3}
                      y={r * 60 + 3}
                      width="54"
                      height="54"
                      rx="11"
                      style={{ "--d": `${(r + c) * 0.22}s` } as CSSProperties}
                    />
                  </g>
                ),
              ),
            )}
            <path className="route" d={ROUTE} pathLength={1} />
            <circle cx="30" cy="30" r="10" fill="#22c55e" />
            <circle cx="270" cy="270" r="10" fill="#fb7185" />
            <g className="car">
              <rect x="-13" y="-8" width="26" height="16" rx="6" fill="#6366f1" />
              <rect x="-2" y="-6" width="9" height="12" rx="3" fill="#bae6fd" />
              <circle cx="-8" cy="-9" r="3" fill="#111827" />
              <circle cx="-8" cy="9" r="3" fill="#111827" />
              <circle cx="8" cy="-9" r="3" fill="#111827" />
              <circle cx="8" cy="9" r="3" fill="#111827" />
            </g>
          </svg>
        </div>
      </section>

      <section className="section">
        <div className="section-title">
          <h2>Three ways to learn</h2>
          <p>Every screen is driven by the same PHP engine, so what you see is what the algorithm really did.</p>
        </div>
        <div className="features">
          {FEATURES.map((f, i) => (
            <Link
              key={f.href}
              href={f.href}
              className="card feature hover-lift"
              style={{ "--c1": f.c1, "--c2": f.c2, animation: `fadeUp .6s ${0.1 + i * 0.12}s both` } as CSSProperties}
            >
              <div className="icon">
                <Icon name={f.icon} />
              </div>
              <h3>{f.title}</h3>
              <p>{f.body}</p>
              <span className="go">
                Try it <Icon name="arrow" size={16} />
              </span>
            </Link>
          ))}
        </div>
      </section>

      <section className="section">
        <div className="section-title">
          <h2>Built as real microservices</h2>
          <p>Each PHP service does one job, can be deployed on its own, and is covered by automated tests.</p>
        </div>
        <div className="card arch">
          <div className="arch-row">
            <div className="arch-node">
              <span className="tag js">NEXT.JS</span>
              <b>Web app</b>
              <small>React, canvas and SVG animation</small>
            </div>
          </div>
          <div className="arch-arrow">HTTPS + JSON</div>
          <div className="arch-row">
            <div className="arch-node php">
              <span className="tag">PHP</span>
              <b>Gateway</b>
              <small>Rate limiting, Redis cache, stats, leaderboard</small>
            </div>
          </div>
          <div className="arch-arrow">internal network</div>
          <div className="arch-row">
            <div className="arch-node php">
              <span className="tag">PHP</span>
              <b>Pathfinder</b>
              <small>SplQueue, SplStack, SplPriorityQueue, Union-Find</small>
            </div>
            <div className="arch-node php">
              <span className="tag">PHP</span>
              <b>Tutor</b>
              <small>Quiz engine, LLM explanations, WhatsApp webhook</small>
            </div>
            <div className="arch-node">
              <span className="tag ai">AI</span>
              <b>LLM provider</b>
              <small>Any OpenAI-compatible API</small>
            </div>
          </div>
          <div className="stack-row">
            {STACK.map((s) => (
              <span key={s} className="badge">
                {s}
              </span>
            ))}
          </div>
        </div>
      </section>
    </div>
  );
}
