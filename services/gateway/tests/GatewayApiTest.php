<?php

declare(strict_types=1);

namespace Gateway\Tests;

use Gateway\Cache\MemoryKv;
use Gateway\Config;
use Gateway\Db\Database;
use Gateway\Deps;
use Gateway\Http\App;
use Gateway\Http\RateLimiter;
use Gateway\Repo\QuizRepository;
use Gateway\Repo\RunRepository;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

/** Runs without MySQL: the database is replaced by one that always fails, which also proves graceful degradation. */
final class GatewayApiTest extends TestCase
{
    private FakeBackend $backend;
    private MemoryKv $kv;

    protected function setUp(): void
    {
        $this->backend = new FakeBackend();
        $this->kv = new MemoryKv();
    }

    /** @return array{0:int,1:array<string,mixed>,2:array<string,string>} */
    private function call(string $method, string $path, ?array $json = null, int $limitGeneral = 100, int $limitAi = 100, array $server = [], string $cors = '', bool $trustProxy = false, array $headers = []): array
    {
        $db = new Database(static fn () => throw new \PDOException('db down'));
        $config = new Config('http://pf', 'http://tutor', '', '', '', '', $trustProxy, $cors, $limitGeneral, $limitAi);
        $app = App::create(new Deps($config, $this->kv, $this->backend, $db, new RunRepository($db), new QuizRepository($db)), new RateLimiter($this->kv, 1_000_000));

        $req = (new ServerRequestFactory())->createServerRequest($method, $path, $server + ['REMOTE_ADDR' => '203.0.113.9']);
        foreach ($headers as $k => $v) {
            $req = $req->withHeader($k, $v);
        }
        if ($json !== null) {
            $req = $req->withHeader('Content-Type', 'application/json')->withBody((new StreamFactory())->createStream(json_encode($json, JSON_THROW_ON_ERROR)));
        }
        $res = $app->handle($req);
        $flat = [];
        foreach ($res->getHeaders() as $name => $values) {
            $flat[strtolower($name)] = implode(',', $values);
        }

        return [$res->getStatusCode(), json_decode((string) $res->getBody(), true) ?? [], $flat];
    }

    public function testProxiesToPathfinderAndSetsSecurityHeaders(): void
    {
        [$status, $body, $h] = $this->call('POST', '/api/maze/generate', ['rows' => 11]);
        $this->assertSame(200, $status);
        $this->assertSame(['rows' => 11], $body['echo']);
        $this->assertSame(['pathfinder POST /v1/maze/generate'], $this->backend->calls);
        $this->assertSame('nosniff', $h['x-content-type-options']);
        $this->assertSame('no-store', $h['cache-control']);
    }

    public function testUpstreamValidationErrorsPassThrough(): void
    {
        $this->backend->responses['pathfinder POST /v1/maze/generate'] = [422, ['error' => 'rows and cols must be odd']];
        [$status, $body] = $this->call('POST', '/api/maze/generate', ['rows' => 20]);
        $this->assertSame(422, $status);
        $this->assertSame('rows and cols must be odd', $body['error']);
    }

    public function testMapRouteIsCachedAndOnlyForwardedOnce(): void
    {
        $this->call('POST', '/api/map/route', ['from' => 'sea', 'to' => 'mia']);
        [, , $h] = $this->call('POST', '/api/map/route', ['from' => 'sea', 'to' => 'mia']);
        $this->assertSame('HIT', $h['x-cache']);
        $this->call('POST', '/api/map/route', ['from' => 'sea', 'to' => 'den']);
        $this->assertCount(2, $this->backend->calls, 'different request is a miss, repeated one is a hit');
    }

    public function testUpstreamErrorsAreNotCached(): void
    {
        $this->backend->responses['pathfinder POST /v1/map/route'] = [422, ['error' => 'bad']];
        $this->call('POST', '/api/map/route', ['from' => 'x', 'to' => 'y']);
        $this->call('POST', '/api/map/route', ['from' => 'x', 'to' => 'y']);
        $this->assertCount(2, $this->backend->calls);
    }

    public function testBackendDownGives502(): void
    {
        $this->backend->down = true;
        [$status, $body] = $this->call('GET', '/api/quiz');
        $this->assertSame(502, $status);
        $this->assertArrayHasKey('error', $body);
    }

    public function testDatabaseOutageDoesNotBreakSolving(): void
    {
        $this->backend->responses['pathfinder POST /v1/grid/solve'] = [200, ['results' => [['algorithm' => 'bfs', 'found' => true, 'visited' => 3, 'cost' => 2, 'durationMs' => 0.1]]]];
        [$status, $body] = $this->call('POST', '/api/grid/solve', ['rows' => 2]);
        $this->assertSame(200, $status);
        $this->assertCount(1, $body['results']);

        [$status] = $this->call('GET', '/api/stats');
        $this->assertSame(503, $status);
    }

    public function testRateLimitReturns429WithRetryAfterAndResetsPerClient(): void
    {
        for ($i = 0; $i < 3; $i++) {
            [$status, , $h] = $this->call('GET', '/api/algorithms', limitGeneral: 3);
            $this->assertSame(200, $status);
            $this->assertSame((string) (2 - $i), $h['x-ratelimit-remaining']);
        }
        [$status, $body, $h] = $this->call('GET', '/api/algorithms', limitGeneral: 3);
        $this->assertSame(429, $status);
        $this->assertArrayHasKey('retry-after', $h);
        $this->assertGreaterThan(0, (int) $h['retry-after']);
        $this->assertArrayHasKey('error', $body);

        [$status] = $this->call('GET', '/api/algorithms', limitGeneral: 3, server: ['REMOTE_ADDR' => '198.51.100.7']);
        $this->assertSame(200, $status, 'another client has its own budget');
    }

    public function testAiEndpointsHaveTheirOwnTighterBucket(): void
    {
        $this->call('POST', '/api/chat', ['message' => 'hi'], limitAi: 1);
        [$status] = $this->call('POST', '/api/chat', ['message' => 'hi'], limitAi: 1);
        $this->assertSame(429, $status);
        [$status] = $this->call('GET', '/api/algorithms', limitAi: 1);
        $this->assertSame(200, $status, 'AI limit must not consume the general budget');
    }

    public function testForwardedForOnlyTrustedBehindProxyAndUsesLastEntry(): void
    {
        $spoof = ['X-Forwarded-For' => '1.1.1.1, 9.9.9.9'];
        // Not trusted: header ignored, so a spoofer cannot dodge the limit by rotating values.
        $this->call('GET', '/api/algorithms', limitGeneral: 1, headers: $spoof);
        [$status] = $this->call('GET', '/api/algorithms', limitGeneral: 1, headers: ['X-Forwarded-For' => '2.2.2.2, 8.8.8.8']);
        $this->assertSame(429, $status);

        $this->kv = new MemoryKv();
        $this->call('GET', '/api/algorithms', limitGeneral: 1, trustProxy: true, headers: $spoof);
        [$status] = $this->call('GET', '/api/algorithms', limitGeneral: 1, trustProxy: true, headers: ['X-Forwarded-For' => '5.5.5.5, 9.9.9.9']);
        $this->assertSame(429, $status, 'same last entry (added by our proxy) shares a budget');
        [$status] = $this->call('GET', '/api/algorithms', limitGeneral: 1, trustProxy: true, headers: ['X-Forwarded-For' => '1.1.1.1, 7.7.7.7']);
        $this->assertSame(200, $status);
    }

    public function testHealthIsNeverRateLimited(): void
    {
        for ($i = 0; $i < 5; $i++) {
            [$status] = $this->call('GET', '/health', limitGeneral: 1);
            $this->assertSame(200, $status);
        }
    }

    public function testCorsPreflight(): void
    {
        [$status, , $h] = $this->call('OPTIONS', '/api/map/route', cors: 'http://localhost:3000');
        $this->assertSame(204, $status);
        $this->assertSame('http://localhost:3000', $h['access-control-allow-origin']);
        $this->assertStringContainsString('POST', $h['access-control-allow-methods']);

        [, , $h] = $this->call('GET', '/api/algorithms');
        $this->assertArrayNotHasKey('access-control-allow-origin', $h);
    }

    public function testQuizAnswerValidatesPlayerAndStillAnswersWithoutDatabase(): void
    {
        $this->backend->responses['tutor POST /v1/quiz/answer'] = [200, ['correct' => true, 'correctIndex' => 1, 'explanation' => 'x']];
        [$status] = $this->call('POST', '/api/quiz/answer', ['id' => 'abcd1234', 'choice' => 1, 'player' => '<b>x</b>']);
        $this->assertSame(422, $status);

        [$status, $body] = $this->call('POST', '/api/quiz/answer', ['id' => 'abcd1234', 'choice' => 1, 'player' => 'Ada']);
        $this->assertSame(200, $status);
        $this->assertTrue($body['correct']);
        $this->assertFalse($body['scored'], 'with the database down the answer is still graded but not scored');
    }

    public function testStatusReportsServices(): void
    {
        $this->backend->responses['tutor GET /v1/status'] = [200, ['llmConfigured' => true, 'whatsappConfigured' => false]];
        [$status, $body] = $this->call('GET', '/api/status');
        $this->assertSame(200, $status);
        $this->assertSame('ok', $body['services']['pathfinder']);
        $this->assertSame('down', $body['services']['database']);
        $this->assertTrue($body['llmConfigured']);
        $this->assertFalse($body['whatsappConfigured']);
    }

    public function testNonJsonBodyIs422(): void
    {
        [$status] = $this->call('POST', '/api/chat');
        $this->assertSame(422, $status);
    }
}
