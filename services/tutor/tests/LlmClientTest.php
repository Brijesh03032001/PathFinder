<?php

declare(strict_types=1);

namespace Tutor\Tests;

use GuzzleHttp\Client;
use GuzzleHttp\Handler\MockHandler;
use GuzzleHttp\HandlerStack;
use GuzzleHttp\Middleware;
use GuzzleHttp\Psr7\Response;
use PHPUnit\Framework\TestCase;
use Tutor\Config;
use Tutor\Llm\LlmUnavailable;
use Tutor\Llm\OpenAiCompatibleClient;

final class LlmClientTest extends TestCase
{
    /** @var list<array{request:\Psr\Http\Message\RequestInterface}> */
    private array $history = [];

    /** @param list<Response> $queue */
    private function client(array $queue, string $key = 'secret-key'): OpenAiCompatibleClient
    {
        $this->history = [];
        $stack = HandlerStack::create(new MockHandler($queue));
        $stack->push(Middleware::history($this->history));

        return new OpenAiCompatibleClient(new Client(['handler' => $stack]), 'https://llm.test/v1', $key, 'some/model');
    }

    private static function ok(string $text): Response
    {
        return new Response(200, [], json_encode(['choices' => [['message' => ['content' => $text]]]], JSON_THROW_ON_ERROR));
    }

    /** @return array<string,mixed> */
    private function sentBody(int $i): array
    {
        return json_decode((string) $this->history[$i]['request']->getBody(), true, 512, JSON_THROW_ON_ERROR);
    }

    public function testSendsBearerKeyAndSystemMessage(): void
    {
        $text = $this->client([self::ok('  hello  ')])->complete('be brief', [['role' => 'user', 'content' => 'hi']]);
        $this->assertSame('hello', $text);
        $this->assertSame('Bearer secret-key', $this->history[0]['request']->getHeaderLine('Authorization'));
        $this->assertSame('https://llm.test/v1/chat/completions', (string) $this->history[0]['request']->getUri());
        $this->assertSame(['system', 'user'], array_column($this->sentBody(0)['messages'], 'role'));
    }

    public function testRetriesWithoutSystemRoleWhenModelRejectsIt(): void
    {
        $text = $this->client([new Response(400, [], '{"error":"system role not supported"}'), self::ok('folded ok')])
            ->complete('be brief', [['role' => 'user', 'content' => 'question']]);

        $this->assertSame('folded ok', $text);
        $this->assertCount(2, $this->history);
        $second = $this->sentBody(1)['messages'];
        $this->assertSame(['user'], array_column($second, 'role'));
        $this->assertStringContainsString('be brief', $second[0]['content']);
        $this->assertStringContainsString('question', $second[0]['content']);
    }

    public function testAuthFailureDoesNotRetryAndFallsBack(): void
    {
        $client = $this->client([new Response(401, [], '{"error":"bad key"}')]);
        $this->expectException(LlmUnavailable::class);
        try {
            $client->complete('s', [['role' => 'user', 'content' => 'q']]);
        } finally {
            $this->assertCount(1, $this->history, '401 is not a template problem, so no second request');
        }
    }

    public function testEmptyKeyFailsWithoutNetwork(): void
    {
        $client = $this->client([], '');
        try {
            $client->complete('s', [['role' => 'user', 'content' => 'q']]);
            $this->fail('expected LlmUnavailable');
        } catch (LlmUnavailable) {
            $this->assertCount(0, $this->history);
        }
    }

    public function testEmptyModelAnswerIsUnavailable(): void
    {
        $this->expectException(LlmUnavailable::class);
        $this->client([self::ok('   ')])->complete('s', [['role' => 'user', 'content' => 'q']]);
    }

    public function testNvidiaKeyAloneSelectsNvidiaDefaults(): void
    {
        $c = Config::fromArray(['NVIDIA_API_KEY' => 'nvapi-x']);
        $this->assertSame('nvapi-x', $c->llmApiKey);
        $this->assertSame(Config::NVIDIA_URL, $c->llmBaseUrl);
        $this->assertSame(Config::NVIDIA_MODEL, $c->llmModel);
    }

    public function testExplicitSettingsBeatNvidiaDefaults(): void
    {
        $c = Config::fromArray(['NVIDIA_API_KEY' => 'nvapi-x', 'LLM_MODEL' => 'meta/other', 'LLM_BASE_URL' => 'https://x.test/v1/']);
        $this->assertSame('meta/other', $c->llmModel);
        $this->assertSame('https://x.test/v1', $c->llmBaseUrl);
    }

    public function testLlmKeyKeepsOpenAiDefaultsAndWinsOverNvidia(): void
    {
        $c = Config::fromArray(['LLM_API_KEY' => 'sk-1', 'NVIDIA_API_KEY' => 'nvapi-x']);
        $this->assertSame('sk-1', $c->llmApiKey);
        $this->assertSame(Config::OPENAI_URL, $c->llmBaseUrl);
        $this->assertSame(Config::OPENAI_MODEL, $c->llmModel);
    }

    public function testNoKeysMeansNoLlm(): void
    {
        $this->assertSame('', Config::fromArray([])->llmApiKey);
    }
}
