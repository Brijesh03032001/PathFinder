# Development guide

## Prerequisites

| Tool | Version | Needed for |
|---|---|---|
| Docker with Compose v2 | recent | running everything, and running PHP tests (no local PHP needed) |
| Node.js | 20 or newer (24 used here) | the web app and the demo tooling |
| ffmpeg | any | only to re-encode the demo video |

You do not need PHP or Composer installed. Every PHP command below runs in a container.

## Run the stack

```bash
cp .env.example .env
docker compose up --build
```

| URL | What |
|---|---|
| <http://localhost:3000> | the app |
| <http://localhost:8080/api/status> | gateway |
| <http://localhost:8081/health> | pathfinder |
| <http://localhost:8082/health> | tutor |

Useful commands:

```bash
docker compose ps                       # status and health
docker compose logs -f gateway tutor    # follow logs
docker compose up -d --build web        # rebuild one service after a change
docker compose down                     # stop (keeps the database volume)
docker compose down -v                  # stop and delete the database
```

## Work on the web app with hot reload

Keep the PHP side in Docker and run Next.js locally:

```bash
docker compose up -d gateway           # starts everything the gateway needs
cd web
npm install
npm run dev                             # http://localhost:3000, proxies to localhost:8080
```

`GATEWAY_URL` defaults to `http://localhost:8080`. Stop the `web` container first if it holds port 3000 (`docker compose stop web`).

## Tests and static analysis

Run these inside each service folder. They work the same locally and in CI.

```bash
cd services/pathfinder        # or tutor, gateway

# install dependencies (creates vendor/)
docker run --rm -v "$PWD":/app -w /app composer:2 install

# unit and API tests
docker run --rm -v "$PWD":/app -w /app php:8.3-cli vendor/bin/phpunit

# static analysis at the strictest practical level
docker run --rm -v "$PWD":/app -w /app php:8.3-cli vendor/bin/phpstan analyse
```

| Service | Tests | Notes |
|---|---|---|
| pathfinder | 35 | algorithm correctness, maze structure, road graph, HTTP API |
| tutor | 34 | explainer, quiz keys, chat history, bot commands, LLM client, webhook security |
| gateway | 18 | proxying, caching, rate limiting, CORS, degraded modes. 4 of them need MySQL. |
| web | 11 | replay engine and animation maths |

### Gateway database tests

They are skipped unless a database is provided. To run them against a throwaway MySQL:

```bash
docker network create pl-test
docker run -d --name pl-mysql --network pl-test \
  -e MYSQL_ROOT_PASSWORD=root -e MYSQL_DATABASE=pathlab_test mysql:8.4

cd services/gateway
docker run --rm --network pl-test -v "$PWD":/app -w /app \
  -e TEST_DB_DSN='mysql:host=pl-mysql;dbname=pathlab_test;charset=utf8mb4' \
  -e TEST_DB_USER=root -e TEST_DB_PASSWORD=root \
  php:8.3-cli sh -c 'docker-php-ext-install pdo_mysql >/dev/null && vendor/bin/phpunit'

docker rm -f pl-mysql && docker network rm pl-test
```

The tests drop and recreate their tables, so never point them at a database you care about.

### Web

```bash
cd web
npm run lint
npx tsc --noEmit
npm test
npm run build
```

## Project layout

```
.
├── services/
│   ├── Dockerfile              one recipe for all three PHP services (--build-arg SERVICE=...)
│   ├── docker/                 Apache and PHP settings
│   ├── pathfinder/             src/Search, src/Maze, src/Map, src/Http, data/usa.json
│   ├── tutor/                  src/Tutor, src/Bot, src/Llm, src/WhatsApp, src/Upstream, src/Store
│   └── gateway/                src/Http, src/Repo, src/Db, src/Cache, migrations/, bin/
├── web/                        Next.js app
├── scripts/                    demo recorder and screenshot tool (Playwright)
├── docs/                       you are here
├── docker-compose.yml
└── .env.example
```

## Conventions

- **PHP:** `declare(strict_types=1)` everywhere, PSR-4 autoloading, `final` classes unless designed for extension, constructor property promotion, readonly where it fits, no framework magic. PHPStan level 8 must pass.
- **Validation:** every request body is checked at the edge with explicit bounds. Throw `InvalidArgumentException` and the error middleware turns it into a 422.
- **Errors:** responses never include stack traces. Log the exception class and location, never request bodies, tokens or upstream messages.
- **TypeScript:** strict mode, no `any`. Keep pure logic in `lib/` with tests, and keep components thin.
- **Commits:** [Conventional Commits](https://www.conventionalcommits.org): `feat(pathfinder): ...`, `fix(web): ...`, `docs: ...`, `test(gateway): ...`, `build:`, `ci:`, `chore:`.

## Recipes

### Add an algorithm

1. In `services/pathfinder/src/Search`, create a class implementing `Algorithm`. For a priority-queue algorithm extend `BestFirst` and implement `priority(float $g, float $h)`. Report every step through `Trace`.
2. Register it in `AlgorithmRegistry` and add a card to `Catalog`.
3. Add a test case in `tests/SearchTest.php`. Optimal algorithms must match Dijkstra's cost on the random-maze tests.
4. In the web app add an entry to `lib/algos.ts` (id, label, colour) and the `AlgoId` type in `lib/types.ts`.
5. Add the id to the whitelists in `Explainer` and `Bot` if the tutor should talk about it.

### Add a city or a road

Edit `services/pathfinder/data/usa.json`. A road is an undirected pair of city ids. The map tests verify that the graph stays connected and that no road is shorter than the straight line between its cities, which is what keeps the heuristic admissible.

### Add a database table

Create `services/gateway/migrations/003_name.sql`. It runs automatically on the next `docker compose up` through the `migrate` service. Never edit a migration that has already been applied.

### Re-record the demo and screenshots

```bash
cd scripts
npm install
npx playwright install chromium
npm run record          # writes scripts/out/demo.webm
npm run screenshots     # writes docs/media/*.png
```

Then convert the video (see `docs/media/README.md`). The stack must be running. Add your `NVIDIA_API_KEY` first if you want the AI model to answer in the video.

## Troubleshooting

| Problem | Fix |
|---|---|
| Port 3000 or 8080 already in use | stop the other process, or change the left side of the port mapping in `docker-compose.yml` |
| `migrate` keeps waiting for the database | MySQL needs about 30 seconds on first start. It retries for a minute. |
| Web shows "The API gateway is unreachable" | `docker compose ps`. In local dev make sure `GATEWAY_URL` points at the gateway. |
| Changes to PHP code have no effect | the image bakes the code in and opcache runs with `validate_timestamps=0`. Rebuild with `docker compose up -d --build <service>`. |
| Everyone gets rate limited behind a proxy | set `TRUST_PROXY=1` (see [deployment.md](deployment.md)) |
| Tutor says "offline" | no model key is set. See [ai-tutor.md](ai-tutor.md). |
