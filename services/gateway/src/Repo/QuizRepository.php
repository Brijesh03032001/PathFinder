<?php

declare(strict_types=1);

namespace Gateway\Repo;

use Gateway\Db\Database;

final class QuizRepository
{
    public function __construct(private readonly Database $db)
    {
    }

    public static function validPlayer(string $name): bool
    {
        return preg_match('/^[A-Za-z0-9_ -]{2,20}$/', $name) === 1;
    }

    /** @return bool true if this was the first scored answer to the question by this player */
    public function score(string $player, string $quizId, bool $correct): bool
    {
        $stmt = $this->db->pdo()->prepare('INSERT IGNORE INTO quiz_answers (player, quiz_id, correct) VALUES (?, ?, ?)');
        $stmt->execute([$player, $quizId, $correct ? 1 : 0]);

        return $stmt->rowCount() === 1;
    }

    /** @return list<array{player:string,correct:int,answered:int}> */
    public function leaderboard(int $limit = 10): array
    {
        $limit = max(1, min(50, $limit));
        $statement = $this->db->pdo()->query(
            "SELECT player, SUM(correct) AS correct, COUNT(*) AS answered FROM quiz_answers
             GROUP BY player ORDER BY correct DESC, answered ASC, player ASC LIMIT $limit",
        ) ?: throw new \RuntimeException('leaderboard query failed');
        $rows = $statement->fetchAll();

        return array_values(array_map(static fn (array $r) => [
            'player' => (string) $r['player'],
            'correct' => (int) $r['correct'],
            'answered' => (int) $r['answered'],
        ], $rows));
    }
}
