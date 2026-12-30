<?php

declare(strict_types=1);

namespace Tutor\Llm;

interface LlmClient
{
    /**
     * @param list<array{role:string,content:string}> $messages
     * @throws LlmUnavailable
     */
    public function complete(string $system, array $messages, int $maxTokens = 400): string;
}
