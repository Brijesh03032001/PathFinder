<?php

declare(strict_types=1);

namespace Pathfinder\Tests;

use Pathfinder\Http\App;
use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;

final class ApiTest extends TestCase
{
    /** @return array{0:int,1:array<string,mixed>} */
    private function call(string $method, string $path, ?array $json = null): array
    {
        $req = (new ServerRequestFactory())->createServerRequest($method, $path);
        if ($json !== null) {
            $req = $req
                ->withHeader('Content-Type', 'application/json')
                ->withBody((new StreamFactory())->createStream(json_encode($json, JSON_THROW_ON_ERROR)));
        }
        $res = App::create(__DIR__ . '/../data')->handle($req);

        return [$res->getStatusCode(), json_decode((string) $res->getBody(), true, 512, JSON_THROW_ON_ERROR)];
    }

    public function testHealth(): void
    {
        [$status, $body] = $this->call('GET', '/health');
        $this->assertSame(200, $status);
        $this->assertSame('ok', $body['status']);
    }

    public function testAlgorithmCatalog(): void
    {
        [, $body] = $this->call('GET', '/v1/algorithms');
        $this->assertSame(['bfs', 'dfs', 'dijkstra', 'astar', 'greedy'], array_column($body['algorithms'], 'id'));
    }

    public function testGenerateThenSolveRoundTrip(): void
    {
        [$status, $maze] = $this->call('POST', '/v1/maze/generate', ['rows' => 15, 'cols' => 15, 'seed' => 5, 'generator' => 'kruskal', 'loops' => 0.2]);
        $this->assertSame(200, $status);
        $this->assertCount(225, $maze['cells']);

        [$status, $solved] = $this->call('POST', '/v1/grid/solve', [
            'rows' => 15, 'cols' => 15, 'cells' => $maze['cells'], 'start' => $maze['start'], 'goal' => $maze['goal'], 'trace' => false,
        ]);
        $this->assertSame(200, $status);
        $this->assertCount(5, $solved['results']);
        $this->assertArrayNotHasKey('events', $solved['results'][0]);
        foreach ($solved['results'] as $r) {
            $this->assertTrue($r['found']);
        }
    }

    public function testMapRoute(): void
    {
        [$status, $body] = $this->call('POST', '/v1/map/route', ['from' => 'sea', 'to' => 'mia', 'algorithms' => ['astar']]);
        $this->assertSame(200, $status);
        $this->assertSame('sea', $body['results'][0]['pathIds'][0]);
        $this->assertSame('mia', end($body['results'][0]['pathIds']));
        $this->assertGreaterThan(0, $body['results'][0]['driveHours']);
    }

    public function testValidationErrorsAre422WithMessage(): void
    {
        $cases = [
            ['/v1/maze/generate', ['rows' => 20, 'cols' => 21]],
            ['/v1/maze/generate', ['generator' => 'nope']],
            ['/v1/grid/solve', ['rows' => 2, 'cols' => 2, 'cells' => [0, 0, 0], 'start' => 0, 'goal' => 1]],
            ['/v1/grid/solve', ['rows' => 2, 'cols' => 2, 'cells' => [0, 9, 0, 0], 'start' => 0, 'goal' => 3]],
            ['/v1/grid/solve', ['rows' => 2, 'cols' => 2, 'cells' => [0, 1, 0, 0], 'start' => 1, 'goal' => 3]],
            ['/v1/grid/solve', ['rows' => 2, 'cols' => 2, 'cells' => [0, 0, 0, 0], 'start' => 0, 'goal' => 3, 'algorithms' => ['teleport']]],
            ['/v1/map/route', ['from' => 'xxx', 'to' => 'mia']],
            ['/v1/map/route', ['from' => 'sea', 'to' => 'mia', 'blocked' => ['mia']]],
        ];
        foreach ($cases as $i => [$path, $payload]) {
            [$status, $body] = $this->call('POST', $path, $payload);
            $this->assertSame(422, $status, "case $i");
            $this->assertNotEmpty($body['error'], "case $i");
        }
    }

    public function testUnknownRouteIs404Json(): void
    {
        [$status, $body] = $this->call('GET', '/nope');
        $this->assertSame(404, $status);
        $this->assertArrayHasKey('error', $body);
    }
}
