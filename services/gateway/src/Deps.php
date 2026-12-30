<?php

declare(strict_types=1);

namespace Gateway;

use Gateway\Cache\Kv;
use Gateway\Cache\MemoryKv;
use Gateway\Cache\RedisKv;
use Gateway\Db\Connection;
use Gateway\Db\Database;
use Gateway\Http\Backend;
use Gateway\Http\HttpBackend;
use Gateway\Repo\QuizRepository;
use Gateway\Repo\RunRepository;
use GuzzleHttp\Client;
use Predis\Client as Redis;

final readonly class Deps
{
    public function __construct(
        public Config $config,
        public Kv $kv,
        public Backend $backend,
        public Database $db,
        public RunRepository $runs,
        public QuizRepository $quizzes,
    ) {
    }

    public static function fromConfig(Config $c): self
    {
        $db = new Database(static fn () => Connection::open($c->dbDsn, $c->dbUser, $c->dbPassword));

        return new self(
            $c,
            $c->redisUrl !== '' ? new RedisKv(new Redis($c->redisUrl)) : new MemoryKv(),
            new HttpBackend(new Client(), ['pathfinder' => $c->pathfinderUrl, 'tutor' => $c->tutorUrl]),
            $db,
            new RunRepository($db),
            new QuizRepository($db),
        );
    }
}
