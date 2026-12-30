CREATE TABLE runs (
    id          BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
    kind        VARCHAR(8)  NOT NULL,
    algorithm   VARCHAR(16) NOT NULL,
    found       TINYINT(1)  NOT NULL,
    visited     INT UNSIGNED NOT NULL,
    cost        DOUBLE      NOT NULL,
    duration_ms DOUBLE      NOT NULL,
    created_at  TIMESTAMP   NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_runs_algorithm (kind, algorithm),
    INDEX idx_runs_created (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;
