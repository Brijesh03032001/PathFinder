# Security policy

## Reporting a vulnerability

Please report security problems privately through GitHub:
**Security tab > Report a vulnerability** on this repository
(<https://github.com/Brijesh03032001/PathFinder/security/advisories/new>).

Include what you found, how to reproduce it and the impact you expect. You will get an acknowledgement within a few days. Please do not disclose the issue publicly until it is fixed.

## Scope

In scope: the PHP services, the Next.js app, the Docker and Compose configuration, and the WhatsApp webhook.

## Built-in protections

| Area | Protection |
|---|---|
| WhatsApp webhook | HMAC-SHA256 signature check on the raw body, constant-time compare, rejects everything when no app secret is configured, deduplicates message ids |
| Input | every field bounds-checked at the service edge (grid size, list lengths, string lengths and patterns) |
| SQL | prepared statements only. The one interpolated value, a `LIMIT`, is cast to a clamped integer. |
| Abuse | per-client rate limits with a tighter bucket for AI endpoints |
| Secrets | environment only, no defaults, `.env` is git-ignored |
| Errors | generic messages to clients. Details are logged server-side without request bodies or credentials. |
| Containers | `no-new-privileges`, non-root web image, internal ports bound to localhost |
| LLM | text-only, no tools or actions, only verified numbers in prompts, bounded input |

## Hardening before you expose it

See the checklist in [docs/deployment.md](docs/deployment.md#checklist): change the database passwords, put TLS in front, set `TRUST_PROXY` only behind a proxy you control, and expose only the webhook path of the tutor.
