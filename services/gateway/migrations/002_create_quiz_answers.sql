CREATE TABLE quiz_answers (
    id         BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    player     VARCHAR(20) NOT NULL,
    quiz_id    CHAR(8)     NOT NULL,
    correct    TINYINT(1)  NOT NULL,
    created_at TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    -- One scored answer per player per question, so a quiz id cannot be replayed for points.
    UNIQUE KEY uniq_player_quiz (player, quiz_id),
    INDEX idx_quiz_player (player)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
