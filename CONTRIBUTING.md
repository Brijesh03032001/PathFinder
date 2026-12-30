# Contributing to PathLab

Thanks for your interest. Bug reports, ideas, docs fixes and new algorithms are all welcome.

## Quick start

```bash
git clone https://github.com/Brijesh03032001/PathFinder.git
cd PathFinder
cp .env.example .env
docker compose up --build
```

The full guide, including how to run each test suite, is in [docs/development.md](docs/development.md).

## Before you open a pull request

Run the checks for the part you changed. CI runs the same ones.

| Changed | Run |
|---|---|
| `services/<name>` | `vendor/bin/phpunit` and `vendor/bin/phpstan analyse` (commands in the dev guide) |
| `web` | `npm run lint`, `npx tsc --noEmit`, `npm test`, `npm run build` |
| docs | check links and that Mermaid diagrams render in the GitHub preview |

New behaviour needs a test. A bug fix needs a test that fails without the fix.

## Commit messages

Use [Conventional Commits](https://www.conventionalcommits.org):

```
feat(pathfinder): add bidirectional search
fix(web): clamp playback position on the first frame
docs: explain webhook retries
test(gateway): cover rate limit reset
```

Types: `feat`, `fix`, `docs`, `test`, `refactor`, `perf`, `build`, `ci`, `chore`. Scope is the service or area. Keep the subject under 72 characters and write it in the imperative.

## Pull request guidelines

- Keep a pull request to one change. Small PRs get reviewed faster.
- Explain what changed and why, and include a screenshot or recording for UI changes.
- Do not commit secrets, `.env` files, `vendor/` or `node_modules/`.
- Do not add unrelated refactors.

## Code style

- PHP: strict types, PSR-4, `final` by default, PHPStan level 8 clean.
- TypeScript: strict mode, no `any`, pure logic in `web/lib` with tests.
- Validate input at service boundaries and never leak internals in error messages.

## Ideas that would be welcome

See the roadmap in the [README](README.md#roadmap). Good first issues are labelled `good first issue`.

## Reporting a security problem

Please do not open a public issue. See [SECURITY.md](SECURITY.md).
