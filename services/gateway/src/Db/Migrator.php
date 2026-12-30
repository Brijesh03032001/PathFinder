<?php

declare(strict_types=1);

namespace Gateway\Db;

use PDO;

/** Applies migrations/*.sql in filename order, once each. */
final class Migrator
{
    public function __construct(private readonly PDO $pdo, private readonly string $dir)
    {
    }

    /** @return list<string> files applied in this run */
    public function run(): array
    {
        $this->pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (name VARCHAR(100) NOT NULL PRIMARY KEY, applied_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB');
        $done = $this->pdo->query('SELECT name FROM schema_migrations') ?: throw new \RuntimeException('cannot read schema_migrations');
        $done = $done->fetchAll(PDO::FETCH_COLUMN);
        $files = glob($this->dir . '/*.sql') ?: [];
        sort($files);

        $applied = [];
        foreach ($files as $file) {
            $name = basename($file);
            if (in_array($name, $done, true)) {
                continue;
            }
            // MySQL DDL commits implicitly, so a transaction would not protect us here.
            $this->pdo->exec((string) file_get_contents($file));
            $stmt = $this->pdo->prepare('INSERT INTO schema_migrations (name) VALUES (?)');
            $stmt->execute([$name]);
            $applied[] = $name;
        }

        return $applied;
    }
}
