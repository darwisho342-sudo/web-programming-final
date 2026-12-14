<?php

declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}

$db = require dirname(__DIR__) . '/config/database.php';
$storage = dirname(__DIR__) . '/storage';
if (!is_dir($storage) && !mkdir($storage) && !is_dir($storage)) {
    throw new RuntimeException('Could not create material storage.');
}

$accounts = [
    ['Maya Chen', 'maya@example.test'],
    ['Sam Rivera', 'sam@example.test'],
];
$courses = [
    ['Java from the Ground Up', 'Programming', '12.00', 'Write small Java programs with worked examples on variables, loops, arrays, and methods.', 'Trace a loop that starts at 1 and stops at 4. Which values print?', 'Write a method named sum that takes an int array and returns the sum of its elements. Test it with an empty array and with negative numbers.'],
    ['Calculus Exam Practice', 'Mathematics', '9.00', 'Practice derivatives and limits with worked exam-style questions.', 'Differentiate f(x) = 3x^2 + 2x.', 'Calculate the limit of (x^2 - 1)/(x - 1) as x approaches 1. Explain the cancellation and why direct substitution fails.'],
    ['Designing Your First Interface', 'Design', '11.00', 'Practice visual hierarchy, spacing, and layout by designing a small dashboard.', 'Sketch two ways to make one button the primary action on a page.', 'Design a dashboard with a title, a primary action, and three summary cards. Compare the hierarchy at desktop and mobile widths.'],
    ['Chemistry Study Notes', 'Science', '8.00', 'Review balancing equations and stoichiometry with short problems and answers.', 'Balance H2 + O2 → H2O.', 'Balance CH4 + O2 → CO2 + H2O and calculate the moles of oxygen needed to burn 2 moles of methane.'],
    ['A Better Exam Revision Plan', 'Study Skills', '5.00', 'Build a revision schedule with short retrieval sessions and timed practice.', 'Write down what you remember from a topic before reopening your notes.', 'Plan three review sessions over a week. Use the first to recall key ideas, the second for timed problems, and the third to revisit mistakes.'],
    ['Python Data Structures', 'Programming', '10.00', 'Learn when to use lists, sets, and dictionaries through small practical exercises.', 'Predict the length of set([1, 1, 2]).', 'Count the frequency of words using a dictionary. Then explain why a set would lose the counts.'],
];

$db->beginTransaction();
try {
    $addUser = $db->prepare('INSERT IGNORE INTO users (display_name, email, password_hash) VALUES (?, ?, ?)');
    foreach ($accounts as [$name, $email]) {
        $addUser->execute([$name, $email, password_hash('CourseDemo2026!', PASSWORD_DEFAULT)]);
    }

    $seller = (int) $db->query("SELECT id FROM users WHERE email = 'maya@example.test'")->fetchColumn();
    $categoryId = $db->prepare('SELECT id FROM categories WHERE name = ?');
    $findCourse = $db->prepare('SELECT id FROM courses WHERE seller_id = ? AND title = ? ORDER BY id LIMIT 1');
    $addCourse = $db->prepare('INSERT INTO courses (seller_id, category_id, title, description, price) VALUES (?, ?, ?, ?, ?)');
    $findMaterial = $db->prepare('SELECT id FROM materials WHERE course_id = ? AND storage_path = ?');
    $addMaterial = $db->prepare('INSERT INTO materials (course_id, title, storage_path, is_preview) VALUES (?, ?, ?, ?)');

    foreach ($courses as $index => [$title, $category, $price, $description, $preview, $notes]) {
        $categoryId->execute([$category]);
        $category = (int) $categoryId->fetchColumn();
        $findCourse->execute([$seller, $title]);
        $course = (int) $findCourse->fetchColumn();
        if (!$course) {
            $addCourse->execute([$seller, $category, $title, $description, $price]);
            $course = (int) $db->lastInsertId();
        }
        foreach (['preview' => $preview, 'notes' => $notes] as $kind => $content) {
            $filename = 'demo-' . ($index + 1) . '-' . $kind . '.txt';
            $path = $storage . '/' . $filename;
            if (!is_file($path) && file_put_contents($path, $title . PHP_EOL . PHP_EOL . $content . PHP_EOL) === false) {
                throw new RuntimeException('Could not write demo material.');
            }
            $findMaterial->execute([$course, $filename]);
            if (!$findMaterial->fetchColumn()) {
                $addMaterial->execute([$course, $kind === 'preview' ? 'Sample exercise' : 'Practice notes', $filename, (int) ($kind === 'preview')]);
            }
        }
    }

    $db->commit();
} catch (Throwable $error) {
    $db->rollBack();
    throw $error;
}

echo "Demo courses and accounts are ready." . PHP_EOL;
