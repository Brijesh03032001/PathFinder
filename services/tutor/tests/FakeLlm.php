<?php

declare(strict_types=1);

namespace Tutor\Tests;

use Tutor\Llm\LlmClient;
use Tutor\Llm\LlmUnavailable;

final class FakeLlm implements LlmClient
{
    /** @var list<array{system:string,messages:list<array{role:string,content:string}>}> */
    public array $calls = [];

    public function __construct(private readonly ?string $answer = null)
    {
    }

    public function complete(string $system, array $messages, int $maxTokens = 400): string
    {
        $this->calls[] = ['system' => $system, 'messages' => $messages];

        return $this->answer ?? throw new LlmUnavailable('no key');
    }
}
