<?php

declare(strict_types=1);

namespace Tutor\Llm;

use GuzzleHttp\ClientInterface;
use GuzzleHttp\Exception\ClientException;
use GuzzleHttp\Exception\GuzzleException;

/** Talks to any OpenAI-style /chat/completions endpoint: OpenAI, NVIDIA NIM, Groq, OpenRouter, Ollama, Gemini compat. */
final class OpenAiCompatibleClient implements LlmClient
{
    public function __construct(
        private readonly ClientInterface $http,
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly string $model,
    ) {
    }

    public function complete(string $system, array $messages, int $maxTokens = 400): string
    {
        if ($this->apiKey === '') {
            throw new LlmUnavailable('LLM_API_KEY is not configured');
        }

        try {
            try {
                $data = $this->request([['role' => 'system', 'content' => $system], ...$messages], $maxTokens);
            } catch (ClientException $e) {
                // Some instruct models (Gemma, for one) reject a separate system role. Retry once with the
                // instructions placed at the top of the first user message.
                if (!in_array($e->getResponse()->getStatusCode(), [400, 422], true)) {
                    throw $e;
                }
                $data = $this->request($this->foldSystem($system, $messages), $maxTokens);
            }
        } catch (GuzzleException | \JsonException $e) {
            // Never put the exception message in logs verbatim: Guzzle includes request details.
            error_log('[tutor] LLM request failed: ' . $e::class);
            throw new LlmUnavailable('LLM request failed', 0, $e);
        }

        $text = $data['choices'][0]['message']['content'] ?? null;
        if (!is_string($text) || trim($text) === '') {
            throw new LlmUnavailable('LLM returned no text');
        }

        return trim($text);
    }

    /**
     * @param list<array{role:string,content:string}> $messages
     * @return array<string,mixed>
     */
    private function request(array $messages, int $maxTokens): array
    {
        $response = $this->http->request('POST', $this->baseUrl . '/chat/completions', [
            'headers' => ['Authorization' => 'Bearer ' . $this->apiKey],
            'json' => [
                'model' => $this->model,
                'max_tokens' => $maxTokens,
                'temperature' => 0.3,
                'messages' => $messages,
            ],
            'timeout' => 30,
            'connect_timeout' => 5,
        ]);
        $data = json_decode((string) $response->getBody(), true, 512, JSON_THROW_ON_ERROR);

        return is_array($data) ? $data : [];
    }

    /**
     * @param list<array{role:string,content:string}> $messages
     * @return list<array{role:string,content:string}>
     */
    private function foldSystem(string $system, array $messages): array
    {
        $folded = $messages;
        foreach ($folded as $i => $m) {
            if ($m['role'] === 'user') {
                $folded[$i]['content'] = $system . "\n\n---\n\n" . $m['content'];

                return $folded;
            }
        }

        return [['role' => 'user', 'content' => $system], ...$folded];
    }
}
