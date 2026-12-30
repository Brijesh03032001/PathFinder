<?php

declare(strict_types=1);

namespace Gateway\Tests;

use Gateway\Db\Connection;
use Gateway\Db\Database;
use Gateway\Db\Migrator;
use Gateway\Repo\QuizRepository;
use Gateway\Repo\RunRepository;
use PDO;
use PHPUnit\Framework\TestCase;

/** Integration tests against a real MySQL. Set TEST_DB_DSN, TEST_DB_USER, TEST_DB_PASSWORD to run them. */
final class DatabaseTest extends TestCase
{
    private PDO $pdo;
    private Database $db;

    protected function setUp(): void
    {
        $dsn = getenv('TEST_DB_DSN');
        if ($dsn === false || $dsn === '') {
            $this->markTestSkipped('TEST_DB_DSN is not set');
        }
        $this->pdo = Connection::open($dsn, (string) getenv('TEST_DB_USER'), (string) getenv('TEST_DB_PASSWORD'));
        foreach (['runs', 'quiz_answers', 'schema_migrations'] as $table) {
            $this->pdo->exec("DROP TABLE IF EXISTS $table");
        }
        (new Migrator($this->pdo, __DIR__ . '/../migrations'))->run();
        $this->db = Database::fromPdo($this->pdo);
    }

    public function testMigratorIsIdempotent(): void
    {
        $this->assertSame([], (new Migrator($this->pdo, __DIR__ . '/../migrations'))->run());
        $this->assertSame(2, (int) $this->pdo->query('SELECT COUNT(*) FROM schema_migrations')->fetchColumn());
    }

    public function testRunStatsAreAggregatedPerAlgorithm(): void
    {
        $repo = new RunRepository($this->db);
        $this->assertSame(3, $repo->record('grid', [
            ['algorithm' => 'astar', 'found' => true, 'visited' => 10, 'cost' => 20.0, 'durationMs' => 1.0],
            ['algorithm' => 'astar', 'found' => true, 'visited' => 30, 'cost' => 40.0, 'durationMs' => 3.0],
            ['algorithm' => 'dfs', 'found' => false, 'visited' => 5, 'cost' => 0, 'durationMs' => 0.5],
        ]));
        $repo->record('map', [['algorithm' => 'astar', 'found' => true, 'visited' => 7, 'cost' => 100.0, 'durationMs' => 0.2]]);
        $this->assertSame(0, $repo->record('grid', ['junk', ['no' => 'algorithm']]));

        $rows = [];
        foreach ($repo->stats() as $r) {
            $rows[$r['kind'] . '/' . $r['algorithm']] = $r;
        }
        $this->assertSame(2, $rows['grid/astar']['runs']);
        $this->assertSame(20.0, $rows['grid/astar']['avgVisited']);
        $this->assertSame(30.0, $rows['grid/astar']['avgCost']);
        $this->assertSame(0.0, $rows['grid/dfs']['successRate']);
        $this->assertSame(1, $rows['map/astar']['runs']);
    }

    public function testQuizScoringIsOncePerPlayerPerQuestion(): void
    {
        $repo = new QuizRepository($this->db);
        $this->assertTrue($repo->score('Ada', 'aaaa1111', true));
        $this->assertFalse($repo->score('Ada', 'aaaa1111', true), 'replaying a quiz id earns nothing');
        $this->assertTrue($repo->score('Ada', 'bbbb2222', true));
        $this->assertTrue($repo->score('Linus', 'aaaa1111', true));
        $this->assertTrue($repo->score('Linus', 'bbbb2222', false));
        $this->assertTrue($repo->score('Grace', 'aaaa1111', true));

        $board = $repo->leaderboard();
        $this->assertSame(['Ada', 'Grace', 'Linus'], array_column($board, 'player'));
        $this->assertSame([2, 1, 1], array_column($board, 'correct'));
        $this->assertSame([2, 1, 2], array_column($board, 'answered'));
    }

    public function testPlayerNameValidation(): void
    {
        foreach (['Ada', 'a_b-c 9', 'xx'] as $ok) {
            $this->assertTrue(QuizRepository::validPlayer($ok), $ok);
        }
        foreach (['', 'a', str_repeat('x', 21), "x'; DROP TABLE runs;--", '<b>', "line\nbreak"] as $bad) {
            $this->assertFalse(QuizRepository::validPlayer($bad), $bad);
        }
    }
}
