<?php

declare(strict_types=1);

namespace Tutor;

/** Environment-driven settings. Nothing secret has a default. */
final readonly class Config
{
    public const OPENAI_URL = 'https://api.openai.com/v1';
    public const OPENAI_MODEL = 'gpt-4o-mini';
    public const NVIDIA_URL = 'https://integrate.api.nvidia.com/v1';
    public const NVIDIA_MODEL = 'google/gemma-3-12b-it';

    public function __construct(
        public string $pathfinderUrl,
        public string $llmBaseUrl,
        public string $llmApiKey,
        public string $llmModel,
        public string $redisUrl,
        public string $whatsappVerifyToken,
        public string $whatsappAppSecret,
        public string $whatsappToken,
        public string $whatsappPhoneId,
    ) {
    }

    public static function fromEnv(): self
    {
        return self::fromArray(getenv());
    }

    /**
     * Provider selection:
     *  - LLM_API_KEY set: use LLM_BASE_URL / LLM_MODEL, defaulting to OpenAI.
     *  - Only NVIDIA_API_KEY set: use NVIDIA NIM (OpenAI-compatible) with sensible defaults.
     *  Explicit LLM_BASE_URL and LLM_MODEL always win.
     *
     * @param array<string,mixed> $env
     */
    public static function fromArray(array $env): self
    {
        $get = static fn (string $k, string $d = ''): string => isset($env[$k]) && is_string($env[$k]) && $env[$k] !== '' ? $env[$k] : $d;

        $nvidiaOnly = $get('LLM_API_KEY') === '' && $get('NVIDIA_API_KEY') !== '';
        $key = $get('LLM_API_KEY') !== '' ? $get('LLM_API_KEY') : $get('NVIDIA_API_KEY');

        return new self(
            rtrim($get('PATHFINDER_URL', 'http://pathfinder'), '/'),
            rtrim($get('LLM_BASE_URL', $nvidiaOnly ? self::NVIDIA_URL : self::OPENAI_URL), '/'),
            $key,
            $get('LLM_MODEL', $nvidiaOnly ? self::NVIDIA_MODEL : self::OPENAI_MODEL),
            $get('REDIS_URL'),
            $get('WHATSAPP_VERIFY_TOKEN'),
            $get('WHATSAPP_APP_SECRET'),
            $get('WHATSAPP_TOKEN'),
            $get('WHATSAPP_PHONE_ID'),
        );
    }
}
