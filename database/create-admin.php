<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$displayName = trim($argv[1] ?? '');
$adminUsername = strtolower($displayName);
$email = strtolower(trim($argv[2] ?? ''));

if (!preg_match('/\A[a-z0-9][a-z0-9 ._-]{1,59}\z/', $adminUsername)
    || strlen($email) > 254 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    fwrite(STDERR, "Usage: php database/create-admin.php \"admin username\" admin@example.test" . PHP_EOL);
    exit(1);
}

$db = require dirname(__DIR__) . '/config/database.php';
$password = bin2hex(random_bytes(12));
try {
    $statement = $db->prepare('INSERT INTO users (display_name, email, username, is_admin, password_hash)
        VALUES (?, ?, ?, TRUE, ?)');
    $statement->execute([$displayName, $email, $adminUsername, password_hash($password, PASSWORD_DEFAULT)]);
} catch (PDOException $error) {
    if ((int) ($error->errorInfo[1] ?? 0) !== 1062) {
        throw $error;
    }
    fwrite(STDERR, 'This username or email already exists.' . PHP_EOL);
    exit(1);
}

echo 'Admin username: ' . $adminUsername . PHP_EOL;
echo 'Generated password: ' . $password . PHP_EOL;
