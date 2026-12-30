<?php

declare(strict_types=1);

require __DIR__ . '/../vendor/autoload.php';

use Gateway\Config;
use Gateway\Db\Connection;
use Gateway\Db\Migrator;

$config = Config::fromEnv();
$pdo = null;
// The database container may still be starting; retry for about a minute.
for ($attempt = 1; $attempt <= 30; $attempt++) {
    try {
        $pdo = Connection::open($config->dbDsn, $config->dbUser, $config->dbPassword);
        break;
    } catch (PDOException) {
        fwrite(STDERR, "waiting for database ($attempt/30)...\n");
        sleep(2);
    }
}
if ($pdo === null) {
    fwrite(STDERR, "could not connect to the database\n");
    exit(1);
}

$applied = (new Migrator($pdo, __DIR__ . '/../migrations'))->run();
echo $applied === [] ? "database is up to date\n" : 'applied: ' . implode(', ', $applied) . "\n";
