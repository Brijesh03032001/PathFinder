<?php

declare(strict_types=1);

namespace Gateway;

final readonly class Config
{
    public function __construct(
        public string $pathfinderUrl,
        public string $tutorUrl,
        public string $dbDsn,
        public string $dbUser,
        public string $dbPassword,
        public string $redisUrl,
        public bool $trustProxy,
        public string $corsOrigin,
        public int $limitGeneral,
        public int $limitAi,
    ) {
    }

    public static function fromEnv(): self
    {
        $env = static fn (string $k, string $d = ''): string => (string) (getenv($k) !== false ? getenv($k) : $d);

        return new self(
            rtrim($env('PATHFINDER_URL', 'http://pathfinder'), '/'),
            rtrim($env('TUTOR_URL', 'http://tutor'), '/'),
            $env('DB_DSN'),
            $env('DB_USER'),
            $env('DB_PASSWORD'),
            $env('REDIS_URL'),
            $env('TRUST_PROXY') === '1',
            $env('CORS_ORIGIN'),
            max(1, (int) $env('RATE_LIMIT_GENERAL', '240')),
            max(1, (int) $env('RATE_LIMIT_AI', '30')),
        );
    }
}
