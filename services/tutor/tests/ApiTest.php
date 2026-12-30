<?php

declare(strict_types=1);

namespace Tutor\Tests;

use PHPUnit\Framework\TestCase;
use Slim\Psr7\Factory\ServerRequestFactory;
use Slim\Psr7\Factory\StreamFactory;
use Tutor\Config;
use Tutor\Deps;
use Tutor\Http\App;
use Tutor\Store\MemoryStore;

final class ApiTest extends TestCase
{
    private const SECRET = 'app-secret';

    private FakeMessenger $messenger;
    private MemoryStore $store;

    protected function setUp(): void
    {
        $this->messenger = new FakeMessenger();
        $this->store = new MemoryStore();
    }

    /** @return array{0:int,1:string} */
    private function call(string $method, string $path, ?string $rawBody = null, array $headers = [], ?FakeLlm $llm = null): array
    {
        $config = new Config('http://pf', 'http://llm', '', 'm', '', 'verify-me', self::SECRET, 'tok', 'pid');
        $app = App::create(new Deps($config, $llm ?? new FakeLlm(), new FakePathfinder(), $this->store, $this->messenger));
        $req = (new ServerRequestFactory())->createServerRequest($method, $path);
        foreach ($headers as $k => $v) {
            $req = $req->withHeader($k, $v);
        }
        if ($rawBody !== null) {
            $req = $req->withHeader('Content-Type', 'application/json')->withBody((new StreamFactory())->createStream($rawBody));
        }
        $res = $app->handle($req);

        return [$res->getStatusCode(), (string) $res->getBody()];
    }

    private function sign(string $body, string $secret = self::SECRET): string
    {
        return 'sha256=' . hash_hmac('sha256', $body, $secret);
    }

    private static function incoming(string $id, string $from, string $text): string
    {
        return json_encode(['entry' => [['changes' => [['value' => ['messages' => [['id' => $id, 'from' => $from, 'type' => 'text', 'text' => ['body' => $text]]]]]]]]], JSON_THROW_ON_ERROR);
    }

    public function testExplainEndpoint(): void
    {
        [$status, $body] = $this->call('POST', '/v1/explain', json_encode(['results' => [['algorithm' => 'astar', 'found' => true, 'cost' => 5, 'visited' => 3, 'pathLength' => 2]]]));
        $this->assertSame(200, $status);
        $this->assertSame('offline', json_decode($body, true)['source']);

        [$status] = $this->call('POST', '/v1/explain', json_encode(['results' => 'nope']));
        $this->assertSame(422, $status);
    }

    public function testQuizEndpoints(): void
    {
        [, $body] = $this->call('GET', '/v1/quiz');
        $q = json_decode($body, true);
        [$status, $res] = $this->call('POST', '/v1/quiz/answer', json_encode(['id' => $q['id'], 'choice' => 0]));
        $this->assertSame(200, $status);
        $this->assertArrayHasKey('correct', json_decode($res, true));

        [$status] = $this->call('POST', '/v1/quiz/answer', json_encode(['id' => 'x', 'choice' => 9]));
        $this->assertSame(422, $status);
    }

    public function testSimulatorEndpoint(): void
    {
        [$status, $body] = $this->call('POST', '/v1/bot', json_encode(['user' => 'demo', 'text' => 'route Seattle to Sacramento']));
        $this->assertSame(200, $status);
        $this->assertStringContainsString('Seattle → Sacramento', json_decode($body, true)['reply']);
    }

    public function testWebhookVerification(): void
    {
        [$status, $body] = $this->call('GET', '/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=verify-me&hub.challenge=12345');
        $this->assertSame([200, '12345'], [$status, $body]);
        [$status] = $this->call('GET', '/webhook/whatsapp?hub.mode=subscribe&hub.verify_token=wrong&hub.challenge=1');
        $this->assertSame(403, $status);
        [$status] = $this->call('GET', '/webhook/whatsapp');
        $this->assertSame(403, $status);
    }

    public function testWebhookRejectsMissingOrBadSignature(): void
    {
        $payload = self::incoming('m1', '15550001', 'help');
        [$status] = $this->call('POST', '/webhook/whatsapp', $payload);
        $this->assertSame(401, $status);
        [$status] = $this->call('POST', '/webhook/whatsapp', $payload, ['X-Hub-Signature-256' => $this->sign($payload, 'wrong')]);
        $this->assertSame(401, $status);
        [$status] = $this->call('POST', '/webhook/whatsapp', $payload, ['X-Hub-Signature-256' => 'sha256=']);
        $this->assertSame(401, $status);
        $this->assertSame([], $this->messenger->sent);
    }

    public function testWebhookAnswersOnceAndDedupesRetries(): void
    {
        $payload = self::incoming('m2', '15550002', 'route Seattle to Sacramento using astar');
        $headers = ['X-Hub-Signature-256' => $this->sign($payload)];

        [$status, $body] = $this->call('POST', '/webhook/whatsapp', $payload, $headers);
        $this->assertSame(200, $status);
        $this->assertSame(1, json_decode($body, true)['handled']);
        $this->assertSame('15550002', $this->messenger->sent[0][0]);
        $this->assertStringContainsString('Seattle → Portland → Sacramento', $this->messenger->sent[0][1]);

        [, $body] = $this->call('POST', '/webhook/whatsapp', $payload, $headers);
        $this->assertSame(0, json_decode($body, true)['handled'], 'Meta retry must not produce a second reply');
        $this->assertCount(1, $this->messenger->sent);
    }

    public function testWebhookIgnoresStatusUpdatesAndNonText(): void
    {
        $payload = json_encode(['entry' => [['changes' => [['value' => ['statuses' => [['id' => 's1']], 'messages' => [['id' => 'm3', 'from' => '1', 'type' => 'image']]]]]]]]);
        [$status, $body] = $this->call('POST', '/webhook/whatsapp', $payload, ['X-Hub-Signature-256' => $this->sign($payload)]);
        $this->assertSame(200, $status);
        $this->assertSame(0, json_decode($body, true)['handled']);
    }

    public function testStatusNeverLeaksSecrets(): void
    {
        [, $body] = $this->call('GET', '/v1/status');
        $this->assertStringNotContainsString(self::SECRET, $body);
        $this->assertStringNotContainsString('tok', str_replace('whatsappConfigured', '', $body));
    }
}
