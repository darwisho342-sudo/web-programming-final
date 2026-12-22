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
    ['omar darwish', 'omar@example.test'],
    ['ali hesham', 'ali@example.test'],
    ['Nora Patel', 'nora@example.test'],
];
$courses = [
    ['Java from the Ground Up', 'Programming', '12.00', 'Write small Java programs with worked examples on variables, loops, arrays, and methods.', 'Trace a loop that starts at 1 and stops at 4. Which values print?', 'Write a method named sum that takes an int array and returns the sum of its elements. Test it with an empty array and with negative numbers.'],
    ['Calculus Exam Practice', 'Mathematics', '9.00', 'Practice derivatives and limits with worked exam-style questions.', 'Differentiate f(x) = 3x^2 + 2x.', 'Calculate the limit of (x^2 - 1)/(x - 1) as x approaches 1. Explain the cancellation and why direct substitution fails.'],
    ['Designing Your First Interface', 'Design', '11.00', 'Practice visual hierarchy, spacing, and layout by designing a small dashboard.', 'Sketch two ways to make one button the primary action on a page.', 'Design a dashboard with a title, a primary action, and three summary cards. Compare the hierarchy at desktop and mobile widths.'],
    ['Chemistry Study Notes', 'Science', '8.00', 'Review balancing equations and stoichiometry with short problems and answers.', 'Balance H2 + O2 → H2O.', 'Balance CH4 + O2 → CO2 + H2O and calculate the moles of oxygen needed to burn 2 moles of methane.'],
    ['A Better Exam Revision Plan', 'Study Skills', '5.00', 'Build a revision schedule with short retrieval sessions and timed practice.', 'Write down what you remember from a topic before reopening your notes.', 'Plan three review sessions over a week. Use the first to recall key ideas, the second for timed problems, and the third to revisit mistakes.'],
    ['Python Data Structures', 'Programming', '10.00', 'Learn when to use lists, sets, and dictionaries through small practical exercises.', 'Predict the length of set([1, 1, 2]).', 'Count the frequency of words using a dictionary. Then explain why a set would lose the counts.'],
    ['SQL Queries for Beginners', 'Programming', '7.50', 'Filter, group, and join records in a small course marketplace database.', 'Write a SELECT statement that lists course titles priced below 10 dollars, ordered by price.', 'Join courses to categories and count published courses per category. Include categories with zero courses. Then explain why a condition on courses in WHERE can accidentally hide empty categories.', 'nora@example.test'],
    ['Responsive Layouts with CSS Grid', 'Design', '6.50', 'Build a responsive course catalog with CSS Grid using repeat, minmax, and flexible gaps.', 'Sketch how six course cards should flow on a phone and on a desktop.', 'Create a grid using repeat(auto-fit, minmax(min(100%, 14rem), 1fr)). Test a long course title at 320px and 1024px and explain how the grid avoids horizontal scrolling.', 'nora@example.test'],
    ['Git and GitHub Team Practice', 'Programming', '4.00', 'Practice branches, descriptive commits, and pull-request reviews in a two-person project.', 'Create a feature branch and inspect how git status changes after editing a file.', 'Make one focused commit, push the branch, and ask a teammate to review the diff. After merging, update your local main and trace the commit in git log.', 'nora@example.test'],
    ['Python Functions and Variables', 'Programming', '7.00', 'Write small Python functions that accept inputs, return values, and can be tested individually.', 'Write a function named total that multiplies a price by a quantity.', 'Write format_receipt(name, unit_price, quantity). Test a quantity of zero and a price with cents, and keep prompts and printing outside the function.', 'nora@example.test'],
];
$youtubePreviews = [
    'Java from the Ground Up' => ['A74TOX803D0', 'Java Programming for Beginners', 'freeCodeCamp.org'],
    'Calculus Exam Practice' => ['WUvTyaaNkzM', 'The essence of calculus', '3Blue1Brown'],
    'Chemistry Study Notes' => ['UL1jmJaUkaQ', 'Stoichiometry', 'Crash Course'],
    'SQL Queries for Beginners' => ['HXV3zeQKqGY', 'SQL Tutorial for Beginners', 'freeCodeCamp.org'],
    'Responsive Layouts with CSS Grid' => ['rg7Fvvl3taU', 'Learn CSS Grid the easy way', 'Kevin Powell'],
    'Git and GitHub Team Practice' => ['RGOj5yH7evk', 'Git and GitHub for Beginners', 'freeCodeCamp.org'],
    'Python Functions and Variables' => ['JP7ITIXGpHk', 'CS50P: Functions and Variables', 'CS50'],
];

$previewLessons = require __DIR__ . '/demo-previews.php';

$db->beginTransaction();
try {
    $addUser = $db->prepare('INSERT IGNORE INTO users (display_name, email, password_hash) VALUES (?, ?, ?)');
    foreach ($accounts as [$name, $email]) {
        $addUser->execute([$name, $email, password_hash('CourseDemo2026!', PASSWORD_DEFAULT)]);
    }

    $findSeller = $db->prepare('SELECT id FROM users WHERE email = ?');
    $categoryId = $db->prepare('SELECT id FROM categories WHERE name = ?');
    $findCourse = $db->prepare('SELECT id FROM courses WHERE seller_id = ? AND title = ? ORDER BY id LIMIT 1');
    $addCourse = $db->prepare('INSERT INTO courses (seller_id, category_id, title, description, price) VALUES (?, ?, ?, ?, ?)');
    $findMaterial = $db->prepare('SELECT id FROM materials WHERE course_id = ? AND storage_path = ?');
    $addMaterial = $db->prepare('INSERT INTO materials (course_id, title, storage_path, is_preview) VALUES (?, ?, ?, ?)');

    $addVideo = $db->prepare('INSERT INTO course_video_previews (course_id, video_id, title, publisher)
                             VALUES (?, ?, ?, ?) ON DUPLICATE KEY UPDATE video_id = course_video_previews.video_id');

    foreach ($courses as $index => $entry) {
        [$title, $category, $price, $description, $preview, $notes] = $entry;
        $findSeller->execute([$entry[6] ?? 'maya@example.test']);
        $seller = (int) $findSeller->fetchColumn();
        $categoryId->execute([$category]);
        $category = (int) $categoryId->fetchColumn();
        $findCourse->execute([$seller, $title]);
        $course = (int) $findCourse->fetchColumn();
        if (!$course) {
            $addCourse->execute([$seller, $category, $title, $description, $price]);
            $course = (int) $db->lastInsertId();
        }
        if (isset($youtubePreviews[$title])) {
            $addVideo->execute([$course, ...$youtubePreviews[$title]]);
        }
        foreach (['preview' => $preview, 'notes' => $notes] as $kind => $content) {
            $filename = 'demo-' . ($index + 1) . '-' . $kind . '.txt';
            $path = $storage . '/' . $filename;
            $previous = $title . "\n\n" . $content . "\n";
            $material = $kind === 'preview' ? $title . "\n\n" . ($previewLessons[$title] ?? $content) . "\n" : $previous;
            $writeMaterial = !is_file($path);
            if (!$writeMaterial && $material !== $previous) {
                $savedPreview = file_get_contents($path);
                if ($savedPreview === false) {
                    throw new RuntimeException('Could not read demo preview.');
                }
                $writeMaterial = str_replace("\r\n", "\n", $savedPreview) === $previous;
            }
            if ($writeMaterial && file_put_contents($path, $material, LOCK_EX) === false) {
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

echo "Demo courses, accounts, and video previews are ready." . PHP_EOL;
