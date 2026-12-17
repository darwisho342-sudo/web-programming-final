<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$db = require dirname(__DIR__) . '/config/database.php';
$column = $db->query("SELECT 1 FROM information_schema.COLUMNS
    WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'courses' AND COLUMN_NAME = 'is_published'");

if (!$column->fetchColumn()) {
    try {
        $db->exec('ALTER TABLE courses ADD COLUMN is_published BOOLEAN NOT NULL DEFAULT TRUE AFTER price');
    } catch (PDOException $error) {
        if ((int) ($error->errorInfo[1] ?? 0) !== 1060) {
            throw $error;
        }
        // Another migration process added the column after the check.
    }
}

echo 'Draft listing schema is ready.' . PHP_EOL;
