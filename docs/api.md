# API reference

The browser talks to the web app, which proxies `/api/*` to the **gateway**. The gateway is the public API. The pathfinder and tutor services also have their own endpoints, listed at the end for debugging and for integrating the WhatsApp webhook.

Base URL in development: `http://localhost:3000/api` (through the web proxy) or `http://localhost:8080/api` (the gateway directly).

All bodies are JSON. All errors have the same shape:

```json
{ "error": "rows and cols must be odd" }
```

| Status | Meaning |
|---|---|
| 200 | success |
| 204 | CORS preflight |
| 422 | the request failed validation. The message says which field. |
| 429 | rate limit reached. See `Retry-After`. |
| 502 | a backend service is unreachable |
| 503 | the database is unreachable (stats and leaderboard only) |

## Headers

| Header | On | Meaning |
|---|---|---|
| `X-RateLimit-Limit`, `X-RateLimit-Remaining` | every `/api` response | requests allowed and left in the current minute |
| `Retry-After` | 429 | seconds until the window resets |
| `X-Cache` | cached endpoints | `HIT` or `MISS` |

Limits are per client and per minute. Defaults are 240 for general endpoints and 30 for the AI endpoints (`/api/explain`, `/api/chat`, `/api/bot`, `/api/quiz`). Change them with `RATE_LIMIT_GENERAL` and `RATE_LIMIT_AI`.

## Gateway endpoints

### `GET /api/status`

Health of each service and whether the AI model and WhatsApp are configured.

```json
{
  "services": { "gateway": "ok", "pathfinder": "ok", "tutor": "ok", "database": "ok" },
  "llmConfigured": true,
  "whatsappConfigured": false
}
```

### `GET /api/algorithms`

Teaching metadata for the five algorithms, plus the available maze generators. Cached for 1 hour.

```json
{
  "algorithms": [
    {
      "id": "astar",
      "name": "A* Search",
      "dataStructure": "Priority queue / min-heap (SplPriorityQueue)",
      "optimal": "yes, when the heuristic never overestimates",
      "time": "O(E) in the best case, exponential in the worst case",
      "space": "O(V)",
      "summary": "Dijkstra plus a heuristic that pulls the search toward the goal. ..."
    }
  ],
  "mazeGenerators": ["backtracker", "prim", "kruskal"]
}
```

### `GET /api/map`

The road graph. The order of `cities` defines the node ids used by route results. Cached for 1 hour.

```json
{
  "cities": [{ "id": "sea", "name": "Seattle", "state": "WA", "lat": 47.6062, "lon": -122.3321 }],
  "roads":  [{ "from": "sea", "to": "pdx", "miles": 167.2 }]
}
```

### `POST /api/maze/generate`

| Field | Type | Default | Rules |
|---|---|---|---|
| `generator` | string | `backtracker` | `backtracker`, `prim` or `kruskal` |
| `rows`, `cols` | integer | 21 | odd, 5 to 81 |
| `seed` | integer | random | 0 to 4294967295. The same seed gives the same maze. |
| `loops` | number | 0 | 0 to 1, fraction of extra walls to remove |
| `mud` | number | 0 | 0 to 1, fraction of open cells that become mud |

```bash
curl -s localhost:8080/api/maze/generate -H 'content-type: application/json' \
  -d '{"rows":21,"cols":21,"seed":7,"generator":"kruskal","loops":0.15,"mud":0.08}'
```

```json
{
  "rows": 21, "cols": 21,
  "cells": [1, 1, 1, "..."],
  "start": 22, "goal": 418,
  "seed": 7, "generator": "kruskal"
}
```

`cells` is row-major. `0` is open, `1` is a wall and `2` is mud. A node id is `row * cols + col`.

### `POST /api/grid/solve`

Runs algorithms on a grid you supply, such as one you edited by hand.

| Field | Type | Rules |
|---|---|---|
| `rows`, `cols` | integer | 2 to 81 |
| `cells` | integer[] | exactly `rows * cols` values, each 0, 1 or 2 |
| `start`, `goal` | integer | node ids, neither may be a wall |
| `algorithms` | string[] | optional, default all five |
| `trace` | boolean | optional, default `true`. Set `false` to omit `path` and `events`. |

```json
{
  "results": [
    {
      "algorithm": "astar",
      "found": true,
      "cost": 116,
      "pathLength": 96,
      "visited": 292,
      "maxFrontier": 15,
      "durationMs": 0.39,
      "path": [22, 23, 24],
      "events": [[0, 22, -1], [1, 22], [0, 23, 22]]
    }
  ]
}
```

Run statistics are stored in MySQL for each result.

### `POST /api/map/route`

| Field | Type | Rules |
|---|---|---|
| `from`, `to` | string | city ids from `/api/map`. Neither may be closed. |
| `blocked` | string[] | up to 20 closed city ids |
| `algorithms` | string[] | optional, default all five |
| `trace` | boolean | optional, default `true` |

Each result has the same fields as above, and also:

| Field | Meaning |
|---|---|
| `pathIds` | the route as city ids |
| `miles` | route length |
| `driveHours` | hours at 62 mph |

Identical requests are served from the cache for 10 minutes (`X-Cache: HIT`). Closing a city that disconnects the route returns `found: false` for every algorithm.

```bash
curl -s localhost:8080/api/map/route -H 'content-type: application/json' \
  -d '{"from":"dal","to":"msy","blocked":["hou"],"trace":false}'
```

### `POST /api/explain`

Sends run summaries to the tutor and returns an explanation. Only the whitelisted numeric fields are read.

```json
{
  "results": [{ "algorithm": "astar", "found": true, "cost": 116, "pathLength": 96, "visited": 292 }],
  "question": "Why did Greedy lose?"
}
```

```json
{ "text": "The cheapest path costs 116, matched by ...", "source": "llm" }
```

`source` is `llm` when a model answered and `offline` when the answer was computed locally.

### `POST /api/chat`

```json
{ "sessionId": "web-3f2a9c", "message": "How does Kruskal build a maze?" }
```

`sessionId` is 1 to 64 letters, digits, `-`, `_` or `+`. `message` is 1 to 500 characters. The tutor keeps the last 6 turns per session for one hour. Returns `{ "text": "...", "source": "llm" | "offline" }`.

### `POST /api/bot`

The same brain that answers WhatsApp, for the in-browser simulator.

```json
{ "user": "web-1a2b3c", "text": "route Seattle to Miami using astar" }
```

Returns `{ "reply": "..." }`. See [whatsapp.md](whatsapp.md) for the commands.

### `GET /api/quiz`

```json
{
  "id": "bdd19892",
  "prompt": "Driving from Cleveland to San Diego, which algorithm visits the fewest cities?",
  "options": ["A*", "BFS", "DFS", "Dijkstra"]
}
```

The answer key is held server-side for one hour. Some questions are generated by running the real engine, so the key can never be wrong.

### `POST /api/quiz/answer`

```json
{ "id": "bdd19892", "choice": 0, "player": "Ada" }
```

`choice` is 0 to 3. `player` is optional, 2 to 20 letters, digits, spaces, `-` or `_`.

```json
{ "correct": true, "correctIndex": 0, "explanation": "Cities visited: BFS 52, ...", "scored": true }
```

`scored` is `true` only for the first answer a player gives to a question.

### `GET /api/leaderboard`

Top 10 players, ordered by correct answers, then fewest questions answered.

```json
{ "leaderboard": [{ "player": "Ada", "correct": 8, "answered": 10 }] }
```

### `GET /api/stats`

Averages per algorithm over every stored run.

```json
{
  "stats": [
    { "kind": "grid", "algorithm": "astar", "runs": 24, "successRate": 1,
      "avgVisited": 185, "avgCost": 74, "avgDurationMs": 0.21 }
  ]
}
```

## Internal services

These are bound to `127.0.0.1` in Compose.

### Pathfinder (port 8081)

| Method and path | Same as gateway |
|---|---|
| `GET /health` | |
| `GET /v1/algorithms` | `/api/algorithms` |
| `GET /v1/map` | `/api/map` |
| `POST /v1/maze/generate` | `/api/maze/generate` |
| `POST /v1/grid/solve` | `/api/grid/solve` |
| `POST /v1/map/route` | `/api/map/route` |

### Tutor (port 8082)

| Method and path | Same as gateway |
|---|---|
| `GET /health` | |
| `GET /v1/status` | part of `/api/status` |
| `POST /v1/explain` | `/api/explain` |
| `POST /v1/chat` | `/api/chat` |
| `POST /v1/bot` | `/api/bot` |
| `GET /v1/quiz`, `POST /v1/quiz/answer` | `/api/quiz`, `/api/quiz/answer` (without scoring) |
| `GET /webhook/whatsapp` | Meta subscription handshake |
| `POST /webhook/whatsapp` | incoming messages, requires `X-Hub-Signature-256` |

## CORS

The web app proxies requests, so no CORS configuration is needed. To call the gateway from another origin, set `CORS_ORIGIN` on the gateway to that origin. No origin is allowed by default.
