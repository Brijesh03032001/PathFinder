<?php

declare(strict_types=1);

namespace Gateway\Http;

use Gateway\Deps;
use Gateway\Repo\QuizRepository;
use Psr\Container\ContainerInterface;
use Psr\Http\Message\ResponseInterface as Response;
use Psr\Http\Message\ServerRequestInterface as Request;
use Psr\Http\Server\RequestHandlerInterface as Handler;
use Slim\App as SlimApp;
use Slim\Exception\HttpException;
use Slim\Factory\AppFactory;

final class App
{
    private const AI_PREFIXES = ['/api/explain', '/api/chat', '/api/bot', '/api/quiz'];

    /** @return SlimApp<ContainerInterface|null> */
    public static function create(Deps $d, ?RateLimiter $limiter = null): SlimApp
    {
        $limiter ??= new RateLimiter($d->kv);
        $app = AppFactory::create();
        $app->addBodyParsingMiddleware();
        $app->addRoutingMiddleware();

        // Added last, so it runs first: every response gets headers, and limits apply before any work.
        self::errors($app);
        $app->add(self::rateLimit($d, $limiter, $app));
        $app->add(self::headers($d));

        $app->get('/health', static fn (Request $q, Response $r) => Json::respond($r, ['status' => 'ok', 'service' => 'gateway']));

        $app->get('/api/status', static function (Request $q, Response $r) use ($d) {
            $report = ['gateway' => 'ok'];
            foreach (['pathfinder', 'tutor'] as $service) {
                try {
                    $report[$service] = $d->backend->call($service, 'GET', '/health')[0] === 200 ? 'ok' : 'degraded';
                } catch (BackendUnavailable) {
                    $report[$service] = 'down';
                }
            }
            try {
                $d->db->pdo()->query('SELECT 1');
                $report['database'] = 'ok';
            } catch (\Throwable) {
                $report['database'] = 'down';
            }
            $ai = ['llmConfigured' => false, 'whatsappConfigured' => false];
            try {
                [$status, $body] = $d->backend->call('tutor', 'GET', '/v1/status');
                if ($status === 200) {
                    $ai = ['llmConfigured' => (bool) ($body['llmConfigured'] ?? false), 'whatsappConfigured' => (bool) ($body['whatsappConfigured'] ?? false)];
                }
            } catch (BackendUnavailable) {
            }

            return Json::respond($r, ['services' => $report] + $ai);
        });

        // Static catalogs: cache for an hour.
        $app->get('/api/algorithms', self::forward($d, 'pathfinder', 'GET', '/v1/algorithms', cacheTtl: 3600));
        $app->get('/api/map', self::forward($d, 'pathfinder', 'GET', '/v1/map', cacheTtl: 3600));

        $app->post('/api/maze/generate', self::forward($d, 'pathfinder', 'POST', '/v1/maze/generate'));
        $app->post('/api/grid/solve', self::forward($d, 'pathfinder', 'POST', '/v1/grid/solve', record: 'grid'));
        // Routes are deterministic, so identical requests are served from cache.
        $app->post('/api/map/route', self::forward($d, 'pathfinder', 'POST', '/v1/map/route', cacheTtl: 600, record: 'map'));

        $app->post('/api/explain', self::forward($d, 'tutor', 'POST', '/v1/explain'));
        $app->post('/api/chat', self::forward($d, 'tutor', 'POST', '/v1/chat'));
        $app->post('/api/bot', self::forward($d, 'tutor', 'POST', '/v1/bot'));
        $app->get('/api/quiz', self::forward($d, 'tutor', 'GET', '/v1/quiz'));

        $app->post('/api/quiz/answer', static function (Request $q, Response $r) use ($d) {
            $body = self::body($q);
            $player = $body['player'] ?? null;
            if ($player !== null && (!is_string($player) || !QuizRepository::validPlayer($player))) {
                throw new \InvalidArgumentException("'player' must be 2-20 letters, digits, spaces, - or _");
            }
            [$status, $data] = $d->backend->call('tutor', 'POST', '/v1/quiz/answer', ['id' => $body['id'] ?? null, 'choice' => $body['choice'] ?? null]);
            $data['scored'] = false;
            if ($status === 200 && is_string($player) && is_string($body['id'] ?? null)) {
                try {
                    $data['scored'] = $d->quizzes->score($player, $body['id'], (bool) ($data['correct'] ?? false));
                } catch (\PDOException $e) {
                    error_log('[gateway] scoring failed: ' . $e::class);
                }
            }

            return Json::respond($r, $data, $status);
        });

        $app->get('/api/leaderboard', static function (Request $q, Response $r) use ($d) {
            return Json::respond($r, ['leaderboard' => $d->quizzes->leaderboard(10)]);
        });

        $app->get('/api/stats', static function (Request $q, Response $r) use ($d) {
            return Json::respond($r, ['stats' => $d->runs->stats()]);
        });

        return $app;
    }

    /**
     * @param 'pathfinder'|'tutor' $service
     * @param 'grid'|'map'|null $record
     */
    private static function forward(Deps $d, string $service, string $method, string $path, int $cacheTtl = 0, ?string $record = null): \Closure
    {
        return static function (Request $q, Response $r) use ($d, $service, $method, $path, $cacheTtl, $record): Response {
            $json = $method === 'POST' ? self::body($q) : null;
            $key = $cacheTtl > 0 ? 'resp:' . hash('sha256', $method . $path . json_encode($json)) : null;

            if ($key !== null && ($hit = $d->kv->get($key)) !== null) {
                $r->getBody()->write($hit);

                return $r->withHeader('Content-Type', 'application/json')->withHeader('X-Cache', 'HIT');
            }

            [$status, $data] = $d->backend->call($service, $method, $path, $json);
            $response = Json::respond($r, $data, $status);

            if ($status === 200) {
                if ($key !== null) {
                    $d->kv->set($key, (string) $response->getBody(), $cacheTtl);
                    $response = $response->withHeader('X-Cache', 'MISS');
                }
                if ($record !== null && isset($data['results']) && is_array($data['results'])) {
                    try {
                        $d->runs->record($record, $data['results']);
                    } catch (\PDOException $e) {
                        // Statistics are a bonus. A database outage must not break the main feature.
                        error_log('[gateway] recording runs failed: ' . $e::class);
                    }
                }
            }

            return $response;
        };
    }

    /** @param SlimApp<ContainerInterface|null> $app */
    private static function rateLimit(Deps $d, RateLimiter $limiter, SlimApp $app): \Closure
    {
        return static function (Request $q, Handler $next) use ($d, $limiter, $app): Response {
            $path = $q->getUri()->getPath();
            if ($path === '/health' || $q->getMethod() === 'OPTIONS') {
                return $next->handle($q);
            }
            $ai = false;
            foreach (self::AI_PREFIXES as $prefix) {
                if (str_starts_with($path, $prefix)) {
                    $ai = true;
                }
            }
            $result = $limiter->hit($ai ? 'ai' : 'general', self::clientIp($q, $d->config->trustProxy), $ai ? $d->config->limitAi : $d->config->limitGeneral);

            if (!$result['allowed']) {
                return Json::respond($app->getResponseFactory()->createResponse(), ['error' => 'Too many requests. Slow down a little.'], 429)
                    ->withHeader('Retry-After', (string) $result['retryAfter'])
                    ->withHeader('X-RateLimit-Limit', (string) $result['limit'])
                    ->withHeader('X-RateLimit-Remaining', '0');
            }

            return $next->handle($q)
                ->withHeader('X-RateLimit-Limit', (string) $result['limit'])
                ->withHeader('X-RateLimit-Remaining', (string) $result['remaining']);
        };
    }

    private static function headers(Deps $d): \Closure
    {
        return static function (Request $q, Handler $next) use ($d): Response {
            $response = $q->getMethod() === 'OPTIONS' ? self::preflight($d, $q) : $next->handle($q);
            $response = $response
                ->withHeader('X-Content-Type-Options', 'nosniff')
                ->withHeader('Referrer-Policy', 'no-referrer');
            if (!$response->hasHeader('Cache-Control')) {
                $response = $response->withHeader('Cache-Control', 'no-store');
            }
            if ($d->config->corsOrigin !== '') {
                $response = $response->withHeader('Access-Control-Allow-Origin', $d->config->corsOrigin)->withHeader('Vary', 'Origin');
            }

            return $response;
        };
    }

    private static function preflight(Deps $d, Request $q): Response
    {
        $response = (new \Slim\Psr7\Response())->withStatus(204);
        if ($d->config->corsOrigin === '') {
            return $response;
        }

        return $response
            ->withHeader('Access-Control-Allow-Methods', 'GET, POST, OPTIONS')
            ->withHeader('Access-Control-Allow-Headers', 'Content-Type')
            ->withHeader('Access-Control-Max-Age', '600');
    }

    /** Behind a trusted proxy the last X-Forwarded-For entry is the one the proxy itself appended. */
    private static function clientIp(Request $q, bool $trustProxy): string
    {
        if ($trustProxy) {
            $parts = array_filter(array_map('trim', explode(',', $q->getHeaderLine('X-Forwarded-For'))));
            if ($parts !== []) {
                return (string) end($parts);
            }
        }

        return (string) ($q->getServerParams()['REMOTE_ADDR'] ?? 'unknown');
    }

    /** @return array<string,mixed> */
    private static function body(Request $req): array
    {
        $body = $req->getParsedBody();
        if (!is_array($body)) {
            throw new \InvalidArgumentException('Request body must be a JSON object');
        }

        return $body;
    }

    /** @param SlimApp<ContainerInterface|null> $app */
    private static function errors(SlimApp $app): void
    {
        $handler = static function (Request $req, \Throwable $e) use ($app): Response {
            $res = $app->getResponseFactory()->createResponse();
            [$status, $message] = match (true) {
                $e instanceof \InvalidArgumentException => [422, $e->getMessage()],
                $e instanceof BackendUnavailable => [502, 'A backend service is unavailable. Please retry shortly.'],
                $e instanceof \PDOException => [503, 'The database is unavailable.'],
                $e instanceof HttpException => [$e->getCode(), $e->getTitle()],
                default => [500, 'Internal server error'],
            };
            if ($status >= 500) {
                error_log(sprintf('[gateway] %s: %s in %s:%d', $e::class, $e->getMessage(), $e->getFile(), $e->getLine()));
            }

            return Json::respond($res, ['error' => $message], $status);
        };

        $app->addErrorMiddleware(false, true, true)->setDefaultErrorHandler($handler);
    }
}
