<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$db = require dirname(__DIR__) . '/config/database.php';
$migrationColumns = [
    ['courses', 'is_published', 'ALTER TABLE courses ADD COLUMN is_published BOOLEAN NOT NULL DEFAULT TRUE AFTER price'],
    ['users', 'username', 'ALTER TABLE users ADD COLUMN username VARCHAR(60) DEFAULT NULL UNIQUE'],
    ['users', 'is_admin', 'ALTER TABLE users ADD COLUMN is_admin BOOLEAN NOT NULL DEFAULT FALSE'],
];
$column = $db->prepare('SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = ? AND COLUMN_NAME = ?');

foreach ($migrationColumns as [$table, $name, $statement]) {
    $column->execute([$table, $name]);
    if ($column->fetchColumn()) {
        continue;
    }
    try {
        $db->exec($statement);
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1060) {
            throw $error;
        }
        // Another migration process added the column after the check.
    }
}

$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS course_video_previews (
    course_id INT UNSIGNED PRIMARY KEY,
    video_id CHAR(11) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
    title VARCHAR(180) NOT NULL,
    publisher VARCHAR(100) NOT NULL,
    FOREIGN KEY (course_id) REFERENCES courses (id)
) ENGINE=InnoDB
SQL);

$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS login_attempts (
    attempt_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
    failures TINYINT UNSIGNED NOT NULL DEFAULT 0,
    window_started_at DATETIME NOT NULL,
    locked_until DATETIME DEFAULT NULL
) ENGINE=InnoDB
SQL);

echo 'Marketplace schema is ready.' . PHP_EOL;
