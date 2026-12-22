<?php

declare(strict_types=1);

ini_set('session.use_strict_mode', '1');
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
]);
session_start();

$db = require dirname(__DIR__) . '/config/database.php';

function query(string $sql, array $params = []): PDOStatement
{
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}

function one(string $sql, array $params = []): array|false
{
    return query($sql, $params)->fetch();
}

function field(array $source, string $key): string
{
    return is_string($source[$key] ?? null) ? trim($source[$key]) : '';
}

function esc(string|int|float|null $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function url(string $page = 'catalog', array $params = []): string
{
    return '/?' . http_build_query(['page' => $page] + $params);
}

function redirect(string $page, array $params = [], string $fragment = ''): never
{
    $location = url($page, $params);
    if ($fragment !== '') {
        $location .= '#' . rawurlencode($fragment);
    }
    header('Location: ' . $location, true, 303);
    exit;
}

function notice(string $message, string $type = 'success'): void
{
    $_SESSION['notice'] = [$message, $type];
}

function csrf(): string
{
    return $_SESSION['csrf'] ??= bin2hex(random_bytes(32));
}

function tokenField(): string
{
    return '<input type="hidden" name="csrf" value="' . esc(csrf()) . '">';
}

// Format a course price with two decimal places.
function money(string|float $price): string
{
    return '$' . number_format((float) $price, 2);
}

function ownedCourse(int $id, int $userId): array|false
{
    return one('SELECT * FROM courses WHERE id = ? AND seller_id = ? AND archived_at IS NULL', [$id, $userId]);
}

// Group lessons by their section title for display.
function materialOutline(array $materials): array
{
    $sections = [];
    foreach ($materials as $material) {
        $sections[$material['section_title']][] = $material;
    }
    return $sections;
}

// Count completed lessons and identify the next unfinished lesson.
function lessonProgress(array $outline): array
{
    $total = 0;
    $completed = 0;
    $next = null;
    foreach ($outline as $section) {
        foreach ($section as $material) {
            $total++;
            if ($material['is_complete']) {
                $completed++;
            } else {
                $next ??= (int) $material['id'];
            }
        }
    }
    return ['total' => $total, 'completed' => $completed, 'next' => $next];
}

// Return the course IDs stored in the cart.
function cartIds(): array
{
    return array_values($_SESSION['cart'] ?? []);
}

function cartCourses(int $userId, bool $lock = false): array
{
    $ids = cartIds();
    if (!$ids) {
        return [];
    }
    $placeholders = implode(',', array_fill(0, count($ids), '?'));
    return query(
        "SELECT c.*, k.name AS category FROM courses c JOIN categories k ON k.id = c.category_id
         WHERE c.id IN ($placeholders) AND c.archived_at IS NULL AND c.is_published = TRUE AND c.seller_id <> ?
         AND NOT EXISTS (SELECT 1 FROM purchases p WHERE p.course_id = c.id AND p.buyer_id = ?)
         ORDER BY c.id" . ($lock ? ' FOR UPDATE' : ''),
        [...$ids, $userId, $userId]
    )->fetchAll();
}

function failPage(int $status, string $message): void
{
    http_response_code($status);
    $GLOBALS['page'] = 'error';
    $GLOBALS['errorMessage'] = $message;
}
