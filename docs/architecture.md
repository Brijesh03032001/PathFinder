# Architecture

PathLab is four deployable units. Three are PHP 8.3 services built on Slim 4, and one is a Next.js app. MySQL and Redis are the only stateful pieces.

## System overview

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

| Unit | Responsibility | State |
|---|---|---|
| `web` | UI, animation, theme. Proxies `/api/*` to the gateway at request time, so the gateway address is a runtime setting. | none |
| `gateway` | The only service the browser reaches. Rate limits, caches deterministic responses, records run statistics, scores quizzes, reports health. | Redis, MySQL |
| `pathfinder` | The algorithms, maze generators and road graph. Pure computation. | none |
| `tutor` | Explanations, quiz, chat, bot brain, WhatsApp webhook. | Redis (or memory) |

The pathfinder has no dependencies on the other services. It can be scaled out horizontally with no coordination.

## Why this split

- **Compute is isolated.** The algorithm engine is CPU work with no I/O. Keeping it stateless makes it trivial to test and scale.
- **The LLM is optional and contained.** Only the tutor knows about providers and keys. If the model is slow or down, the tutor falls back to answers computed from the run data and the rest of the app is unaffected.
- **One public door.** Rate limiting and caching live in one place instead of being repeated in each service.
- **Failure is partial.** The gateway keeps serving if MySQL is down (statistics are skipped) and fails open if Redis is down.

## Request flow: finding a route

The browser asks for a route. The gateway checks its cache, forwards a miss to the pathfinder, stores the answer, and records the run.

```mermaid
sequenceDiagram
    autonumber
    participant B as Browser
    participant W as web (Next.js)
    participant G as gateway
    participant R as Redis
    participant P as pathfinder
    participant M as MySQL

    B->>W: POST /api/map/route {from, to, blocked}
    W->>G: forward (runtime proxy)
    G->>R: INCR rate-limit counter
    alt over the limit
        G-->>B: 429 + Retry-After
    else allowed
        G->>R: GET response cache (hash of request)
        alt cache hit
            R-->>G: cached JSON
            G-->>B: 200, X-Cache: HIT
        else cache miss
            G->>P: POST /v1/map/route
            P->>P: run 5 algorithms, record traces
            P-->>G: results + event traces
            G->>R: SETEX response (10 min)
            G->>M: INSERT runs (best effort)
            G-->>B: 200, X-Cache: MISS
        end
    end
    B->>B: replay trace events as animation
```

The browser never runs a search. It receives the trace the PHP engine recorded and replays it frame by frame, so what you see is what the algorithm did.

## Request flow: AI explanation

```mermaid
sequenceDiagram
    autonumber
    participant B as Browser
    participant G as gateway
    participant T as tutor
    participant L as LLM provider

    B->>G: POST /api/explain {results[], question}
    G->>T: forward
    T->>T: keep only whitelisted algorithms and numeric fields
    T->>L: chat/completions with verified numbers
    alt model answers
        L-->>T: explanation
        T-->>B: {text, source: "llm"}
    else no key, timeout or error
        T->>T: compute explanation from the numbers
        T-->>B: {text, source: "offline"}
    end
```

The model is only ever shown numbers that came from the engine, and the prompt forbids inventing statistics. When no model is reachable the tutor derives the same kind of explanation deterministically.

## WhatsApp flow

```mermaid
sequenceDiagram
    autonumber
    participant U as WhatsApp user
    participant Me as Meta Cloud API
    participant T as tutor
    participant R as Redis
    participant P as pathfinder

    U->>Me: "route Seattle to Miami"
    Me->>T: POST /webhook/whatsapp + X-Hub-Signature-256
    T->>T: verify HMAC-SHA256 of the raw body
    alt signature invalid or app secret missing
        T-->>Me: 401
    else valid
        T->>R: SET NX message id (24 h)
        alt already seen (Meta retry)
            T-->>Me: 200, nothing sent
        else first delivery
            T->>P: route Seattle to Miami
            P-->>T: results
            T->>Me: send text reply
            Me->>U: reply
            T-->>Me: 200
        end
    end
```

## Pathfinder core model

Algorithms never know whether they are searching a grid or a road map. They talk to the `SearchSpace` interface and report every step to a `Trace`.

```mermaid
classDiagram
    direction LR
    class SearchSpace {
        <<interface>>
        +size() int
        +neighbors(node) iterable
        +edgeCost(from, to) float
        +heuristic(node, goal) float
        +isBlocked(node) bool
    }
    class GridSpace {
        rows, cols
        open / wall / mud
        Manhattan heuristic
    }
    class GraphSpace {
        52 cities, 86 roads
        great-circle heuristic
        closed cities
    }
    class Algorithm {
        <<interface>>
        +id() string
        +search(space, start, goal) SearchResult
    }
    class Bfs
    class Dfs
    class BestFirst {
        <<abstract>>
        #priority(g, h) float
    }
    class Dijkstra
    class AStar
    class Greedy
    class Trace {
        +discovered(node, from)
        +visited(node)
        +finish(parents, goal, found) SearchResult
    }
    class SearchResult {
        path, cost, visited
        maxFrontier, durationMs
        events
    }

    SearchSpace <|.. GridSpace
    SearchSpace <|.. GraphSpace
    Algorithm <|.. Bfs
    Algorithm <|.. Dfs
    Algorithm <|.. BestFirst
    BestFirst <|-- Dijkstra
    BestFirst <|-- AStar
    BestFirst <|-- Greedy
    Algorithm ..> SearchSpace : searches
    Algorithm ..> Trace : records into
    Trace --> SearchResult : builds
```

`Dijkstra`, `AStar` and `Greedy` differ in one line, the `priority()` function. See [algorithms.md](algorithms.md).

## Data model

```mermaid
erDiagram
    RUNS {
        bigint id PK
        varchar kind "grid or map"
        varchar algorithm
        tinyint found
        int visited
        double cost
        double duration_ms
        timestamp created_at
    }
    QUIZ_ANSWERS {
        bigint id PK
        varchar player
        char quiz_id "8 hex chars"
        tinyint correct
        timestamp created_at
    }
    SCHEMA_MIGRATIONS {
        varchar name PK
        timestamp applied_at
    }
```

- `quiz_answers` has a unique key on `(player, quiz_id)`. A question can be scored once per player, so replaying an id cannot farm points.
- Migrations are plain SQL files in `services/gateway/migrations`, applied in filename order by `bin/migrate.php`. The `migrate` container in Compose runs them before the gateway starts.

## What lives in Redis

| Key pattern | Owner | Purpose | TTL |
|---|---|---|---|
| `gw:rl:{bucket}:{client}:{window}` | gateway | fixed-window rate-limit counter | 65 s |
| `gw:resp:{sha256}` | gateway | cached deterministic responses | 10 min to 1 h |
| `tutor:pf:algorithms`, `tutor:pf:cities` | tutor | cached catalog | 1 h |
| `tutor:quiz:{id}` | tutor | correct answer index and explanation | 1 h |
| `tutor:chat:{session}` | tutor | last 6 turns of chat history | 1 h |
| `tutor:bot:{user}:quiz` | tutor | pending quiz of a WhatsApp user | 1 h |
| `tutor:wa:msg:{id}` | tutor | WhatsApp message dedupe | 24 h |

Without `REDIS_URL` both PHP services fall back to an in-process store. That is fine for tests and a single process, but each Apache worker would then keep its own copy, so use Redis for anything real.

## Security boundaries

- Only the web app (3000) is meant to be public. Other ports are bound to `127.0.0.1` in Compose. The tutor is the exception that must be reachable by Meta for the WhatsApp webhook, usually through a tunnel or a reverse proxy.
- All request bodies are validated at the edge of each service with explicit bounds (grid up to 81 × 81, at most 20 closed cities, 500-character messages).
- The WhatsApp webhook fails closed. With no app secret configured, every request is rejected.
- Secrets come from the environment only. Nothing secret has a default value and `.env` is git-ignored.
- Error responses never include stack traces or upstream messages.
