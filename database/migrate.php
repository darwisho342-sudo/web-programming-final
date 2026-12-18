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
    ['materials', 'section_title', "ALTER TABLE materials ADD COLUMN section_title VARCHAR(100) NOT NULL DEFAULT ''"],
    ['materials', 'lesson_order', 'ALTER TABLE materials ADD COLUMN lesson_order INT UNSIGNED NOT NULL DEFAULT 1000'],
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
CREATE TABLE IF NOT EXISTS material_progress (
    buyer_id INT UNSIGNED NOT NULL,
    material_id INT UNSIGNED NOT NULL,
    completed_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, material_id),
    FOREIGN KEY (buyer_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (material_id) REFERENCES materials (id) ON DELETE CASCADE
) ENGINE=InnoDB
SQL);

$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS saved_courses (
    user_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    saved_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, course_id),
    FOREIGN KEY (user_id) REFERENCES users (id) ON DELETE CASCADE,
    FOREIGN KEY (course_id) REFERENCES courses (id) ON DELETE CASCADE
) ENGINE=InnoDB
SQL);

$db->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS course_reviews (
    buyer_id INT UNSIGNED NOT NULL,
    course_id INT UNSIGNED NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating BETWEEN 1 AND 5),
    review_text VARCHAR(600) NOT NULL,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (buyer_id, course_id),
    FOREIGN KEY (buyer_id, course_id) REFERENCES purchases (buyer_id, course_id) ON DELETE CASCADE
) ENGINE=InnoDB
SQL);

echo 'Marketplace schema is ready.' . PHP_EOL;
