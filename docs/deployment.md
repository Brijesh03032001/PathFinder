# Deployment

PathLab ships as a Docker Compose stack. This page covers running it on a single server with HTTPS, and what to change before exposing it to the internet.

## Checklist

- [ ] Set strong `MYSQL_PASSWORD` and `MYSQL_ROOT_PASSWORD` in `.env`
- [ ] Put a reverse proxy with TLS in front of the web app
- [ ] Set `TRUST_PROXY=1` once that proxy appends `X-Forwarded-For`
- [ ] Do not publish ports 8080, 8081 or the database. Compose binds them to `127.0.0.1`.
- [ ] Add `NVIDIA_API_KEY` (or another provider key) if you want AI answers
- [ ] If using WhatsApp, expose only `/webhook/whatsapp` of the tutor
- [ ] Back up the `mysql-data` volume

## Configuration

Everything is set through environment variables, read from `.env` by Compose.

| Variable | Service | Default | Purpose |
|---|---|---|---|
| `MYSQL_PASSWORD`, `MYSQL_ROOT_PASSWORD` | mysql, migrate, gateway | dev passwords | database credentials. **Change them.** |
| `NVIDIA_API_KEY` | tutor | empty | enables the AI model through NVIDIA NIM |
| `LLM_API_KEY`, `LLM_BASE_URL`, `LLM_MODEL` | tutor | empty | any other OpenAI-compatible provider |
| `WHATSAPP_VERIFY_TOKEN`, `WHATSAPP_APP_SECRET`, `WHATSAPP_TOKEN`, `WHATSAPP_PHONE_ID` | tutor | empty | WhatsApp Cloud API |
| `RATE_LIMIT_GENERAL` | gateway | 240 | requests per client per minute |
| `RATE_LIMIT_AI` | gateway | 30 | requests per client per minute to AI endpoints |
| `TRUST_PROXY` | gateway | 0 | trust `X-Forwarded-For` (see below) |
| `CORS_ORIGIN` | gateway | empty | allow one other origin to call the gateway directly |
| `GATEWAY_URL` | web | `http://gateway` in Compose | where the web app proxies `/api` |

## HTTPS with Caddy

Caddy gets and renews certificates automatically. Add it to the stack and stop publishing port 3000.

`Caddyfile`:

```caddyfile
pathlab.example.com {
    encode zstd gzip
    reverse_proxy web:3000
}

# Only the webhook path of the tutor is public.
hooks.example.com {
    @webhook path /webhook/whatsapp
    handle @webhook {
        reverse_proxy tutor:80
    }
    respond 404
}
```

`docker-compose.override.yml`:

```yaml
services:
  caddy:
    image: caddy:2
    restart: unless-stopped
    ports: ["80:80", "443:443"]
    volumes:
      - ./Caddyfile:/etc/caddy/Caddyfile:ro
      - caddy-data:/data
    depends_on: [web, tutor]
  web:
    ports: !reset []
  gateway:
    environment:
      TRUST_PROXY: "1"
volumes:
  caddy-data:
```

### Why `TRUST_PROXY` matters

The gateway rate limits per client IP. From inside Docker every request appears to come from the web container, so without a proxy header all visitors would share one budget.

- With `TRUST_PROXY=0` (default) the gateway uses the socket address and ignores `X-Forwarded-For`. Safe, but everyone shares a limit.
- With `TRUST_PROXY=1` it uses the **last** entry of `X-Forwarded-For`, which is the one your own proxy appended. A visitor can add earlier entries but cannot change the last, so spoofing does not help them.

Only enable it when a proxy you control sits in front. Otherwise a visitor could rotate fake values to dodge the limit.

## Updating

```bash
git pull
docker compose up -d --build
```

Database migrations run automatically through the `migrate` service before the gateway starts. The PHP and web containers are stateless, so they can be rebuilt freely.

## Health checks

Every service has a Docker health check, and `GET /api/status` reports them all in one call:

```bash
curl -s https://pathlab.example.com/api/status
```

```json
{ "services": { "gateway": "ok", "pathfinder": "ok", "tutor": "ok", "database": "ok" },
  "llmConfigured": true, "whatsappConfigured": true }
```

## Backups

All persistent data is in the `mysql-data` volume (run statistics and quiz scores). Redis only holds cache and counters and can be lost safely.

```bash
docker compose exec -T mysql sh -c 'mysqldump -uroot -p"$MYSQL_ROOT_PASSWORD" pathlab' > backup.sql
# restore
docker compose exec -T mysql sh -c 'mysql -uroot -p"$MYSQL_ROOT_PASSWORD" pathlab' < backup.sql
```

## Scaling

| Service | How |
|---|---|
| pathfinder | stateless. `docker compose up -d --scale pathfinder=3` behind a load balancer. |
| tutor | stateless once `REDIS_URL` is set (it is in Compose). Scale the same way. |
| gateway | stateless apart from Redis and MySQL. Scale freely. |
| web | stateless. Scale freely. |

The heaviest request is a 81 × 81 maze search of all five algorithms, which returns a few hundred kilobytes of trace. The searches themselves take milliseconds of PHP time. The gateway caches deterministic route queries, so repeated map requests cost almost nothing.

## Production notes

- PHP runs under Apache with opcache enabled and `validate_timestamps=0`, which is why code changes need a rebuild.
- `display_errors` is off and errors go to stderr, which Docker collects.
- Containers run with `no-new-privileges`. The web image runs as a non-root user.
- Request size is capped (`post_max_size=1M`) and every body field is bounds-checked.
- Logs: `docker compose logs -f`. For long-term retention use Docker's logging driver of your choice.
