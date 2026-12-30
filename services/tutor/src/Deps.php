<?php

declare(strict_types=1);

namespace Tutor;

use GuzzleHttp\Client;
use Predis\Client as Redis;
use Tutor\Llm\LlmClient;
use Tutor\Llm\OpenAiCompatibleClient;
use Tutor\Store\MemoryStore;
use Tutor\Store\RedisStore;
use Tutor\Store\StateStore;
use Tutor\Upstream\HttpPathfinder;
use Tutor\Upstream\Pathfinder;
use Tutor\WhatsApp\CloudApiMessenger;
use Tutor\WhatsApp\Messenger;

/** Everything the HTTP layer needs. Tests build one with fakes, production builds it from the environment. */
final readonly class Deps
{
    public function __construct(
        public Config $config,
        public LlmClient $llm,
        public Pathfinder $pathfinder,
        public StateStore $store,
        public Messenger $messenger,
    ) {
    }

    public static function fromConfig(Config $c): self
    {
        $http = new Client();
        $store = $c->redisUrl !== '' ? new RedisStore(new Redis($c->redisUrl)) : new MemoryStore();

        return new self(
            $c,
            new OpenAiCompatibleClient($http, $c->llmBaseUrl, $c->llmApiKey, $c->llmModel),
            new HttpPathfinder($http, $c->pathfinderUrl, $store),
            $store,
            new CloudApiMessenger($http, $c->whatsappToken, $c->whatsappPhoneId),
        );
    }
}
