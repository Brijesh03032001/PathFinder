<div align="center">

<img src="docs/media/banner.svg" alt="PathLab: watch algorithms think" width="100%">

<br>

**A visual lab for pathfinding algorithms.**<br>
Watch BFS, DFS, Dijkstra, A\* and Greedy search race through mazes and across a 52-city USA road network,<br>
then ask an AI tutor, on the web or on WhatsApp, why one of them won.

<br>

[![CI](https://github.com/Brijesh03032001/PathFinder/actions/workflows/ci.yml/badge.svg)](https://github.com/Brijesh03032001/PathFinder/actions/workflows/ci.yml)
[![License: MIT](https://img.shields.io/badge/license-MIT-22c55e.svg)](LICENSE)
![PHP](https://img.shields.io/badge/PHP-8.3-777BB4?logo=php&logoColor=white)
![Slim](https://img.shields.io/badge/Slim-4-719E40)
![Next.js](https://img.shields.io/badge/Next.js-16-000000?logo=nextdotjs&logoColor=white)
![TypeScript](https://img.shields.io/badge/TypeScript-strict-3178C6?logo=typescript&logoColor=white)
![MySQL](https://img.shields.io/badge/MySQL-8.4-4479A1?logo=mysql&logoColor=white)
![Redis](https://img.shields.io/badge/Redis-7-DC382D?logo=redis&logoColor=white)
![Docker](https://img.shields.io/badge/Docker-Compose-2496ED?logo=docker&logoColor=white)
![PHPStan](https://img.shields.io/badge/PHPStan-level%208-4F5B93)
![Tests](https://img.shields.io/badge/tests-98%20passing-22c55e)

[**Watch the demo**](#-demo) ·
[**Features**](#-features) ·
[**Architecture**](#-architecture) ·
[**Quick start**](#-quick-start) ·
[**Docs**](docs/README.md) ·
[**Roadmap**](#-roadmap)

</div>

---

## 🎬 Demo

<div align="center">

[![PathLab demo: maze race, USA road trip with a driving car, AI tutor, WhatsApp bot, light and dark themes](docs/media/demo.gif)](docs/media/demo.mp4)

**▶ [Watch the full 2.5 minute walkthrough (MP4, 6.6 MB)](docs/media/demo.mp4)**

</div>

The preview above is sped up 5×. The full video shows: the animated home page, a single A\* search, a five-algorithm race, a road trip with Houston closed so the car takes a detour, the tutor chat, the quiz, the WhatsApp bot, the dashboard, and the switch to the light theme.

> The recording was made without an AI model key, so the explanations in it are the tutor's built-in analysis. Add `NVIDIA_API_KEY` and the same panel is answered by a model (see [AI tutor](docs/ai-tutor.md)).

---

## 📖 Contents

<details open>
<summary>Jump to a section</summary>

- [Why PathLab](#-why-pathlab)
- [Features](#-features)
- [Architecture](#-architecture)
- [The algorithms](#-the-algorithms)
- [Quick start](#-quick-start)
- [Turn on the AI tutor](#-turn-on-the-ai-tutor)
- [WhatsApp bot](#-whatsapp-bot)
- [API in 60 seconds](#-api-in-60-seconds)
- [Quality](#-quality)
- [Project structure](#-project-structure)
- [Engineering decisions](#-engineering-decisions)
- [Roadmap](#-roadmap)
- [Documentation](#-documentation)
- [Contributing](#-contributing) · [Security](#-security) · [License](#-license)

</details>

---

## 💡 Why PathLab

Pathfinding is usually taught with a static diagram of a queue and a table of Big-O. It is hard to *feel* why A\* beats Dijkstra, or why Greedy can return a terrible route in a fraction of the time.

PathLab runs the real algorithms on a real PHP backend and replays every decision in the browser:

- **See the frontier.** Cells and cities light up in the order the algorithm considered them, and the final route is drawn on top.
- **Compare fairly.** All five algorithms run on the same maze or the same route, with cost, steps, nodes visited, peak frontier and PHP time side by side.
- **Break things on purpose.** Draw walls and mud, add loops, close a city, and watch the results change.
- **Ask why.** The tutor reads the actual numbers and explains them, and a quiz checks what you learned. Quiz answers come from the engine, never from a language model.

It is also a complete, deployable example of a PHP microservice system: typed, tested, containerised and documented.

---

## ✨ Features

### 🧩 Maze Lab

Generate mazes with **Recursive Backtracker**, **Prim** or **Kruskal** (with a Union-Find), seeded so the same seed always gives the same maze. Add loops and mud, draw your own walls, move the start and goal, then race all five algorithms side by side.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/media/race-dark.png">
  <img alt="Five algorithms racing on the same maze. A* is marked as the winner." src="docs/media/race-light.png">
</picture>

<br>

### 🚗 USA Road Trip

52 cities and 86 highways on a real map. Pick two cities, **close a city to force a detour**, and watch the search spread over the country. A car then drives the winning route with a live odometer.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/media/roadtrip-dark.png">
  <img alt="Dallas to New Orleans with Houston closed. The car takes the route through Little Rock and Memphis." src="docs/media/roadtrip-light.png">
</picture>

<br>

### 🤖 AI tutor, quiz and WhatsApp

<table>
  <tr>
    <td width="50%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/media/tutor-quiz-dark.png">
        <img alt="Quiz with a leaderboard" src="docs/media/tutor-quiz-light.png">
      </picture>
      <p align="center"><sub>Quiz graded by the real engine, with a leaderboard</sub></p>
    </td>
    <td width="50%">
      <picture>
        <source media="(prefers-color-scheme: dark)" srcset="docs/media/whatsapp-dark.png">
        <img alt="WhatsApp bot answering a route request" src="docs/media/whatsapp-light.png">
      </picture>
      <p align="center"><sub>The same bot on WhatsApp, or in the browser simulator</sub></p>
    </td>
  </tr>
</table>

### 📊 Dashboard

Live health of every service and real statistics from every run stored in MySQL.

<picture>
  <source media="(prefers-color-scheme: dark)" srcset="docs/media/dashboard-dark.png">
  <img alt="Dashboard with service health and per-algorithm averages" src="docs/media/dashboard-light.png">
</picture>

### 🌗 Light and dark themes

Both are first class. The theme follows your system until you pick one, is remembered, and is applied before the first paint so there is no flash. Even the canvas drawing switches palette.

<table>
  <tr>
    <td width="50%"><img alt="Home page, dark theme" src="docs/media/home-dark.png"></td>
    <td width="50%"><img alt="Home page, light theme" src="docs/media/home-light.png"></td>
  </tr>
</table>

### Everything at a glance

| | |
|---|---|
| 🧠 **5 algorithms** | BFS, DFS, Dijkstra, A\*, Greedy best-first, each on its textbook SPL structure |
| 🌀 **3 maze generators** | Backtracker (stack), Prim (frontier list), Kruskal (Union-Find), all seeded |
| 🗺️ **Real map** | 52 cities, 86 highways, great-circle heuristic that keeps A\* optimal |
| ⏯️ **Replay controls** | play, pause, step, scrub the timeline, logarithmic speed slider |
| 🏁 **Race mode** | all five algorithms animate together on the same maze |
| ✏️ **Editable boards** | draw walls, mud and endpoints, close cities |
| 💬 **Tutor** | explanations, free chat, quiz and leaderboard, works offline with no key |
| 📱 **WhatsApp** | `route Seattle to Miami`, `explain dijkstra`, `quiz` |
| 🛡️ **Production habits** | rate limiting, caching, validation, signed webhooks, health checks, CI |

---

## 🏗 Architecture

Three PHP services, one Next.js app, MySQL and Redis. The browser only ever talks to the web app, which proxies to a single public gateway.

```mermaid
flowchart LR
    user([Browser]):::client
    wa([WhatsApp user]):::client
    meta[[Meta WhatsApp<br/>Cloud API]]:::ext
    llm[[LLM provider<br/>NVIDIA NIM / OpenAI-compatible]]:::ext

    subgraph edge[Public surface]
        web["web<br/><b>Next.js 16</b><br/>:3000"]:::js
    end

    subgraph internal[Internal network]
        gw["gateway<br/><b>PHP · Slim</b><br/>rate limit · cache · stats"]:::php
        pf["pathfinder<br/><b>PHP · Slim</b><br/>algorithms · mazes · map"]:::php
        tu["tutor<br/><b>PHP · Slim</b><br/>explain · quiz · chat · bot"]:::php
        redis[("Redis<br/>cache · counters · chat state")]:::data
        mysql[("MySQL<br/>runs · quiz scores")]:::data
    end

    user -->|HTTPS| web
    web -->|"/api/* proxy"| gw
    gw --> pf
    gw --> tu
    gw <--> redis
    gw --> mysql
    tu --> pf
    tu <--> redis
    tu -->|chat completions| llm
    wa <--> meta
    meta -->|"POST /webhook/whatsapp"| tu
    tu -->|send message| meta

    classDef php fill:#4f5b93,stroke:#2d3561,color:#fff
    classDef js fill:#0ea5e9,stroke:#0369a1,color:#fff
    classDef data fill:#f59e0b,stroke:#b45309,color:#111
    classDef client fill:#10b981,stroke:#047857,color:#fff
    classDef ext fill:#e5e7eb,stroke:#9ca3af,color:#111
```

| Service | Job | State |
|---|---|---|
| **web** | UI and animation. Proxies `/api/*` at request time, so the gateway address is a runtime setting. | none |
| **gateway** | The only public API. Rate limits, caches deterministic answers, records run statistics, scores the quiz. | Redis, MySQL |
| **pathfinder** | The algorithms, maze generators and road graph. Pure computation. | none |
| **tutor** | Explanations, chat, quiz, bot brain, WhatsApp webhook. | Redis |

### A request, end to end

The browser does not run the search. PHP does, records every step, and the browser replays the recording.

```mermaid
sequenceDiagram
    autonumber
    participant B as Browser
    participant G as gateway
    participant R as Redis
    participant P as pathfinder
    participant M as MySQL

    B->>G: POST /api/map/route {from, to, blocked}
    G->>R: count request
    alt over the limit
        G-->>B: 429 + Retry-After
    else allowed
        G->>R: look up cached response
        alt hit
            R-->>G: cached JSON
            G-->>B: 200 · X-Cache: HIT
        else miss
            G->>P: run all five algorithms
            P-->>G: results + event traces
            G->>R: cache for 10 minutes
            G->>M: store run statistics
            G-->>B: 200 · X-Cache: MISS
        end
    end
    B->>B: replay the trace as animation
```

More diagrams, the data model and the security boundaries are in [docs/architecture.md](docs/architecture.md).

### Resilience by design

| If this fails | What still works |
|---|---|
| LLM provider or no API key | Everything. Explanations and chat fall back to answers computed from the run data. |
| MySQL | Searching, racing, road trips, tutor. Only statistics and the leaderboard are unavailable. |
| Redis | The gateway fails open on rate limiting and skips the cache. |
| Tutor service | Maze Lab and Road Trip are unaffected. |

---

## 🧠 The algorithms

| Algorithm | Frontier | Considers cost | Optimal | Time |
|---|---|:-:|:-:|---|
| **BFS** | `SplQueue` | ✗ | fewest steps | O(V + E) |
| **DFS** | `SplStack` | ✗ | ✗ | O(V + E) |
| **Dijkstra** | `SplPriorityQueue` | ✓ | ✓ | O((V + E) log V) |
| **A\*** | `SplPriorityQueue` | ✓ | ✓ with an admissible heuristic | O(E) best case |
| **Greedy** | `SplPriorityQueue` | ✗ | ✗ | O(E) typical |

Dijkstra, A\* and Greedy are one class with three one-line priority functions: `g`, `g + h` and `h`.

**What it looks like on the same maze** (31 × 31, 12% loops, 8% mud, seed 7):

| Algorithm | Path cost | Nodes visited |
|---|---:|---:|
| BFS | 116 | 463 |
| DFS | 236 | 217 |
| Dijkstra | 116 | 446 |
| **A\*** | **116** | **292** |
| Greedy | 128 | 127 |

A\* finds the same optimal cost as Dijkstra while visiting 35% fewer nodes. Greedy visits the fewest nodes of all and pays for it with a longer route. DFS wanders to a path that costs twice as much.

```mermaid
flowchart TD
    q1{Do all steps cost the same?}
    q1 -- yes --> q2{Need the fewest steps?}
    q2 -- yes --> bfs[BFS]
    q2 -- "no, any path will do" --> dfs[DFS]
    q1 -- no --> q3{Do you have a good<br/>distance estimate to the goal?}
    q3 -- "no" --> dij[Dijkstra]
    q3 -- yes --> q4{Must the path be the cheapest?}
    q4 -- yes --> astar["A*<br/>needs an estimate that never overestimates"]
    q4 -- "speed matters more" --> greedy[Greedy best-first]

    classDef a fill:#0ea5e9,color:#fff,stroke:#0369a1
    classDef b fill:#a855f7,color:#fff,stroke:#7e22ce
    classDef c fill:#10b981,color:#fff,stroke:#047857
    classDef d fill:#f59e0b,color:#111,stroke:#b45309
    classDef e fill:#f43f5e,color:#fff,stroke:#be123c
    class bfs a
    class dfs b
    class dij c
    class astar d
    class greedy e
```

How each one works, why A\* stays optimal on the map, the maze generators and the trace format are in [docs/algorithms.md](docs/algorithms.md).

---

## 🚀 Quick start

You only need **Docker**. No local PHP, Composer or MySQL.

```bash
git clone https://github.com/Brijesh03032001/PathFinder.git
cd PathFinder
cp .env.example .env
docker compose up --build
```

Open **<http://localhost:3000>**. The first build takes a few minutes. Compose starts MySQL and Redis, applies the database migrations, then starts the three PHP services and the web app, each with a health check.

| URL | What |
|---|---|
| <http://localhost:3000> | the app |
| <http://localhost:8080/api/status> | gateway health of every service |

```bash
docker compose ps        # all services should be healthy
docker compose down      # stop
```

Working on the code? See the [development guide](docs/development.md).

---

## 🔑 Turn on the AI tutor

The tutor works with no key. To let a model write the explanations, add an **NVIDIA API key** (free keys at [build.nvidia.com](https://build.nvidia.com)) to `.env`:

```env
NVIDIA_API_KEY=nvapi-xxxxxxxx
```

```bash
docker compose up -d --force-recreate tutor
```

That selects NVIDIA NIM with `google/gemma-3-12b-it`. Any OpenAI-compatible provider works too (OpenAI, Groq, OpenRouter, Gemini, Ollama). The model only ever sees numbers produced by the engine, and a failed or slow call falls back to the built-in analysis. Details: [docs/ai-tutor.md](docs/ai-tutor.md).

---

## 📱 WhatsApp bot

The tutor answers WhatsApp through the Meta Cloud API, and the same bot runs in the website's WhatsApp tab.

| Send | Get |
|---|---|
| `route Seattle to Miami` | all five algorithms compared, with an explanation |
| `route Denver to Boston using astar` | one algorithm and the list of cities |
| `route Dallas to New Orleans avoiding Houston` | a detour |
| `explain dijkstra` | data structure, complexity, optimality |
| `quiz` then `A`, `B`, `C` or `D` | a question graded by the engine |
| anything else | an answer from the tutor |

```mermaid
stateDiagram-v2
    [*] --> Idle
    Idle --> Comparing: route A to B
    Comparing --> Idle: reply sent
    Idle --> AwaitingAnswer: quiz
    AwaitingAnswer --> Idle: A, B, C or D
    Idle --> Chatting: any other text
    Chatting --> Idle: reply sent
```

The webhook verifies Meta's HMAC signature on the raw body, rejects everything when no app secret is set, and ignores duplicate deliveries. Setup steps and a signed `curl` for local testing are in [docs/whatsapp.md](docs/whatsapp.md).

---

## 🔌 API in 60 seconds

```bash
# Generate a seeded maze with loops and mud
curl -s localhost:8080/api/maze/generate -H 'content-type: application/json' \
  -d '{"rows":31,"cols":31,"seed":7,"generator":"kruskal","loops":0.12,"mud":0.08}'

# Drive from Dallas to New Orleans with Houston closed (trace omitted for brevity)
curl -s localhost:8080/api/map/route -H 'content-type: application/json' \
  -d '{"from":"dal","to":"msy","blocked":["hou"],"trace":false}'

# Ask the bot
curl -s localhost:8080/api/bot -H 'content-type: application/json' \
  -d '{"user":"demo","text":"route Seattle to Miami"}'
```

Responses carry `X-RateLimit-*` headers, and cacheable ones carry `X-Cache`. Every endpoint, with request and response examples, is in the [API reference](docs/api.md).

---

## ✅ Quality

| Suite | Tests | Covers |
|---|---:|---|
| `services/pathfinder` | 35 | optimal algorithms agree on cost, BFS is shortest in steps, valid paths, maze structure and reproducibility, road graph connectivity and heuristic admissibility, HTTP API |
| `services/tutor` | 34 | explainer, quiz answer keys, chat history, bot commands, LLM client retries, webhook signature and duplicate handling |
| `services/gateway` | 18 | proxying, caching, rate limits, CORS, degraded modes, MySQL migrations, scoring and leaderboard against a real database |
| `web` | 11 | replay engine and animation maths |
| **Total** | **98** | |

- **PHPStan level 8** is clean on all three services.
- **TypeScript strict** with ESLint, no `any`.
- **CI** runs everything on every push, and finishes by building the whole Docker stack and sending a real route request through it.

```mermaid
flowchart LR
    push([push or PR]) --> php["PHP x3<br/>PHPStan + PHPUnit<br/>MySQL service"]
    push --> web["Web<br/>lint · tsc · tests · build"]
    php --> stack["Full stack smoke test<br/>docker compose up + real request"]
    web --> stack
    stack --> ok([green])
```

Run any suite yourself with the commands in the [development guide](docs/development.md#tests-and-static-analysis).

---

## 🗂 Project structure

```
PathFinder/
├── services/
│   ├── pathfinder/         algorithms, maze generators, road graph
│   │   ├── src/Search      Bfs, Dfs, BestFirst, Dijkstra, AStar, Greedy, Trace
│   │   ├── src/Maze        Backtracker, Prim, Kruskal, DisjointSet
│   │   ├── src/Map         UsaMap, GraphSpace
│   │   └── data/usa.json   52 cities, 86 highways
│   ├── tutor/              Explainer, Quiz, Chat, Bot, LLM client, WhatsApp webhook
│   ├── gateway/            rate limiting, cache, stats, leaderboard, migrations
│   ├── Dockerfile          one recipe for all three PHP services
│   └── docker/             Apache and PHP configuration
├── web/                    Next.js app: Maze Lab, Road Trip, AI Tutor, Dashboard
│   ├── app/                routes and the runtime API proxy
│   ├── components/         canvas renderer, SVG map, tutor panels
│   └── lib/                replay engine, animation maths, theme, hooks (tested)
├── docs/                   architecture, algorithms, API, AI, WhatsApp, frontend, deployment
├── scripts/                Playwright tooling that records the demo and screenshots
├── .github/                CI, Dependabot, issue and PR templates
└── docker-compose.yml
```

---

## 🧭 Engineering decisions

| Decision | Why |
|---|---|
| **PHP records a trace, the browser replays it** | The animation is exactly what the algorithm did, and the UI can scrub, rewind and compare without re-running anything. |
| **One `SearchSpace` interface** | The same algorithm classes search a grid and a road map. A new space needs no changes to any algorithm. |
| **Dijkstra, A\* and Greedy share one class** | The three differ in one line of ranking. Seeing that in the code is part of the lesson. |
| **Quiz answers come from the engine and the catalog** | A language model can be wrong. Questions like "which visits the fewest cities" are decided by actually running the search. |
| **LLM is optional and contained** | Only the tutor knows about providers. Any failure falls back to answers computed locally, so the app never depends on a third party. |
| **Runtime proxy instead of Next.js rewrites** | Rewrites are frozen at build time. A proxy reads `GATEWAY_URL` when the server runs, so one image fits every environment. |
| **Fail closed on the webhook, fail open on the rate limiter** | An unsigned message must never be trusted. A Redis outage must not take the whole API down. |
| **Heuristic admissibility is tested** | Every road is verified to be at least as long as the straight line, which is what keeps A\* optimal on the map. |

<details>
<summary><b>A bug worth telling: the animation that crashed one run in ten</b></summary>

<br>

During recording, the Maze Lab occasionally showed "This page couldn't load" with `Cannot read properties of undefined (reading 'toLocaleString')`.

`requestAnimationFrame` gives you the timestamp of the *start* of the frame, which can be a few milliseconds earlier than a `performance.now()` read just before. On the first frame the elapsed time was slightly negative, so the playback position dropped below zero, the event index became `-1`, and a counter read `prefix[-1]`, which is `undefined`.

It was intermittent because it depended on frame timing. The fix moved the arithmetic into pure functions that clamp to valid ranges (`web/lib/playback.ts`), with a regression test that feeds in a negative delta. Eight consecutive stress runs of the exact flow then passed with no errors.

</details>

---

## 🗺 Roadmap

- [x] Five algorithms with a shared trace format
- [x] Three seeded maze generators with loops and mud
- [x] USA road graph with closed cities and a driving car
- [x] AI tutor with offline fallback, quiz and leaderboard
- [x] WhatsApp bot with signed, deduplicated webhook
- [x] Light and dark themes
- [x] Docker Compose stack, CI with a full-stack smoke test
- [ ] Bidirectional search and Jump Point Search
- [ ] Diagonal movement and weighted terrain brushes
- [ ] Share a maze or a route with a link
- [ ] Streaming explanations from the tutor
- [ ] Prometheus metrics endpoint for the gateway
- [ ] More countries and a way to upload a custom graph

Ideas and pull requests are welcome.

---

## 📚 Documentation

| | |
|---|---|
| [Architecture](docs/architecture.md) | services, request flows, class and data models, security boundaries |
| [Algorithms](docs/algorithms.md) | implementation notes, heuristics, maze generators, trace format |
| [API reference](docs/api.md) | every endpoint with examples |
| [AI tutor](docs/ai-tutor.md) | NVIDIA and other providers, offline mode, safety |
| [WhatsApp bot](docs/whatsapp.md) | commands, connecting a number, webhook security |
| [Frontend](docs/frontend.md) | replay engine, rendering, theming, animation, accessibility |
| [Development](docs/development.md) | running, testing, conventions, extending |
| [Deployment](docs/deployment.md) | HTTPS, configuration, backups, scaling |

---

## 🤝 Contributing

Contributions are welcome. Read [CONTRIBUTING.md](CONTRIBUTING.md) first. In short: keep a pull request to one change, add a test, use [Conventional Commits](https://www.conventionalcommits.org), and make sure `phpstan`, `phpunit`, `eslint`, `tsc` and `npm test` pass.

## 🔒 Security

Found a vulnerability? Please report it privately, see [SECURITY.md](SECURITY.md).

## 📄 License

[MIT](LICENSE) © 2026 Brijesh Kumar

---

<div align="center">

Built by [**Brijesh Kumar**](https://github.com/Brijesh03032001)

If PathLab helped you understand an algorithm, a ⭐ on the repo is appreciated.

</div>
