<?php

declare(strict_types=1);

namespace Gateway\Db;

use PDO;

/** Opens the MySQL connection on first use, so requests that never touch the database never pay for it. */
final class Database
{
    private ?PDO $pdo = null;

    /** @param \Closure():PDO $connect */
    public function __construct(private readonly \Closure $connect)
    {
    }

    public static function fromPdo(PDO $pdo): self
    {
        return new self(static fn () => $pdo);
    }

    public function pdo(): PDO
    {
        return $this->pdo ??= ($this->connect)();
    }
}
