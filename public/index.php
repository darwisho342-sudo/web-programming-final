<?php

declare(strict_types=1);

require dirname(__DIR__) . '/src/bootstrap.php';

$page = field($_GET, 'page') ?: 'catalog';
$userId = (int) ($_SESSION['user_id'] ?? 0);
$user = $userId ? one('SELECT id, display_name, is_admin FROM users WHERE id = ?', [$userId]) : false;
$id = (int) field($_GET, 'id');

try {
    require dirname(__DIR__) . '/src/actions.php';

    if (in_array($page, ['cart', 'library', 'saved', 'seller', 'edit', 'admin'], true) && !$user) {
        notice('Sign in to continue.', 'error');
        redirect('login');
    }

    if ($page === 'material') {
        $material = one('SELECT m.*, c.seller_id, c.archived_at, c.is_published,
                         EXISTS (SELECT 1 FROM purchases p WHERE p.buyer_id = ? AND p.course_id = c.id) AS purchased
                         FROM materials m JOIN courses c ON c.id = m.course_id WHERE m.id = ?', [$userId, $id]);
        if (!$material) {
            failPage(404, 'This material could not be found.');
        } elseif (!((int) $material['seller_id'] === $userId || $material['purchased']
                     || ($material['is_preview'] && $material['is_published'] && $material['archived_at'] === null))) {
            failPage(403, 'Purchase the course to open its full materials.');
        } else {
            $name = basename($material['storage_path']);
            $path = dirname(__DIR__) . '/storage/' . $name;
            $types = ['pdf' => 'application/pdf', 'txt' => 'text/plain; charset=utf-8', 'mp4' => 'video/mp4'];
            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (!is_file($path) || !isset($types[$extension])) {
                failPage(404, 'The material file could not be found.');
            } else {
                header('Content-Type: ' . $types[$extension]);
                header('Content-Length: ' . filesize($path));
                header('X-Content-Type-Options: nosniff');
                header('Cache-Control: private, no-store');
                readfile($path);
                exit;
            }
        }
    }

    $categories = query('SELECT id, name FROM categories ORDER BY name')->fetchAll();
    switch ($page) {
// Collect search, category, and sorting options for the catalog.
        case 'catalog':
            $search = field($_GET, 'q');
            $categoryId = (int) field($_GET, 'category');
            $sort = field($_GET, 'sort');
            $videoOnly = field($_GET, 'video') === '1';
            $videoFilter = $videoOnly ? ['video' => '1'] : [];
            $sortOptions = [
                'newest' => 'Newest',
                'price_asc' => 'Price: low to high',
                'price_desc' => 'Price: high to low',
            ];
            if (!array_key_exists($sort, $sortOptions)) {
                $sort = 'newest';
            }
            $orderBy = match ($sort) {
                'price_asc' => 'c.price ASC, c.created_at DESC, c.id DESC',
                'price_desc' => 'c.price DESC, c.created_at DESC, c.id DESC',
                default => 'c.created_at DESC, c.id DESC',
            };
            $hasVideo = "(EXISTS (SELECT 1 FROM course_video_previews v WHERE v.course_id = c.id)
                         OR EXISTS (SELECT 1 FROM materials m WHERE m.course_id = c.id
                                    AND m.is_preview = TRUE AND m.storage_path LIKE '%.mp4'))";
            $sql = "SELECT c.*, k.name AS category, u.display_name AS seller, $hasVideo AS has_video_preview
                    FROM courses c JOIN categories k ON k.id = c.category_id
                    JOIN users u ON u.id = c.seller_id WHERE c.archived_at IS NULL AND c.is_published = TRUE";
            $params = [];
            if ($search !== '') {
                $term = '%' . strtr($search, ['!' => '!!', '%' => '!%', '_' => '!_']) . '%';
                $sql .= " AND (c.title LIKE ? ESCAPE '!' OR k.name LIKE ? ESCAPE '!')";
                $params = [$term, $term];
            }
            if ($categoryId > 0) {
                $sql .= ' AND c.category_id = ?';
                $params[] = $categoryId;
            }
            if ($videoOnly) {
                $sql .= ' AND ' . $hasVideo;
            }
            $courses = query($sql . ' ORDER BY ' . $orderBy, $params)->fetchAll();
            break;

// Load the course, its lessons, and its reviews for the details page.
        case 'course':
            $course = one('SELECT c.*, k.name AS category, u.display_name AS seller,
                           EXISTS (SELECT 1 FROM purchases p WHERE p.buyer_id = ? AND p.course_id = c.id) AS purchased
                           FROM courses c JOIN categories k ON k.id = c.category_id
                           JOIN users u ON u.id = c.seller_id WHERE c.id = ?', [$userId, $id]);
            $ownsCourse = $course && (int) $course['seller_id'] === $userId;
            if (!$course || ((!$course['is_published'] || $course['archived_at'] !== null) && !$course['purchased'] && !$ownsCourse)) {
                failPage(404, 'This course is no longer available.');
                break;
            }
            $materials = query('SELECT m.id, m.title, m.is_preview, m.section_title, (p.material_id IS NOT NULL) AS is_complete
                FROM materials m LEFT JOIN material_progress p ON p.material_id = m.id AND p.buyer_id = ?
                WHERE m.course_id = ? ORDER BY m.lesson_order, m.id', [$userId, $id])->fetchAll();
            $isSaved = $user && $course['is_published'] && $course['archived_at'] === null
                && one('SELECT 1 FROM saved_courses WHERE user_id = ? AND course_id = ?', [$userId, $id]);
            $reviewStats = one('SELECT COUNT(*) AS total, AVG(rating) AS average_rating FROM course_reviews WHERE course_id = ?', [$id]);
            $reviews = query('SELECT r.rating, r.review_text, u.display_name
                FROM course_reviews r JOIN users u ON u.id = r.buyer_id
                WHERE r.course_id = ? ORDER BY r.updated_at DESC, r.buyer_id DESC LIMIT 10', [$id])->fetchAll();
            $buyerReview = $course['purchased']
                ? one('SELECT rating, review_text FROM course_reviews WHERE course_id = ? AND buyer_id = ?', [$id, $userId])
                : false;
            $outline = materialOutline($materials);
            $progress = $course['purchased'] ? lessonProgress($outline) : null;
            $videoPreview = one('SELECT video_id, title, publisher FROM course_video_previews WHERE course_id = ?', [$id]);
            break;

// Prepare the seller dashboard data.
        case 'seller':
            $sellerSales = one('SELECT COUNT(*) AS purchase_count, COALESCE(SUM(p.price_paid), 0) AS sales_total,
                COUNT(DISTINCT p.course_id) AS courses_sold
                FROM purchases p JOIN courses c ON c.id = p.course_id WHERE c.seller_id = ?', [$userId]);
            $courses = query('SELECT c.*, k.name AS category,
                COALESCE(s.purchase_count, 0) AS purchase_count, COALESCE(s.sales_total, 0) AS sales_total
                FROM courses c JOIN categories k ON k.id = c.category_id
                LEFT JOIN (
                    SELECT p.course_id, COUNT(*) AS purchase_count, SUM(p.price_paid) AS sales_total
                    FROM purchases p JOIN courses owned ON owned.id = p.course_id
                    WHERE owned.seller_id = ? GROUP BY p.course_id
                ) s ON s.course_id = c.id
                WHERE c.seller_id = ? AND c.archived_at IS NULL ORDER BY c.id DESC', [$userId, $userId])->fetchAll();
            break;

// Prepare the course editor data.
        case 'edit':
            $course = $id ? ownedCourse($id, $userId) : ['title' => '', 'description' => '', 'category_id' => 0, 'price' => '', 'is_published' => false];
            if (!$course) {
                failPage(403, 'You can manage only your own active listings.');
                break;
            }
            $materials = $id ? query('SELECT id, title, is_preview, section_title, lesson_order FROM materials
                WHERE course_id = ? ORDER BY lesson_order, id', [$id])->fetchAll() : [];
            $draft = $_SESSION['course_form'] ?? null;
            unset($_SESSION['course_form']);
            if ($draft && $draft[0] === $id) {
                [, $course['title'], $course['description'], $course['category_id'], $course['price']] = $draft;
            }
            break;

// Load the courses currently in the cart.
        case 'cart':
            $courses = cartCourses($userId);
            if (count($courses) !== count(cartIds())) {
                $_SESSION['cart'] = array_column($courses, 'id', 'id');
                notice('Unavailable courses were removed from your cart.', 'error');
            }
            break;

// Load the learner’s bookmarked courses.
        case 'saved':
            $courses = query('SELECT c.*, k.name AS category, u.display_name AS seller
                FROM saved_courses s JOIN courses c ON c.id = s.course_id
                JOIN categories k ON k.id = c.category_id JOIN users u ON u.id = c.seller_id
                WHERE s.user_id = ? AND c.is_published = TRUE AND c.archived_at IS NULL
                ORDER BY s.saved_at DESC, c.id DESC', [$userId])->fetchAll();
            break;

// Load purchased courses and their lesson progress.
        case 'library':
            $courses = query('SELECT c.*, k.name AS category FROM purchases p JOIN courses c ON c.id = p.course_id
                              JOIN categories k ON k.id = c.category_id WHERE p.buyer_id = ? ORDER BY p.purchased_at DESC, c.id DESC', [$userId])->fetchAll();
            $libraryMaterials = query('SELECT m.id, m.course_id, m.section_title, (mp.material_id IS NOT NULL) AS is_complete
                FROM purchases p JOIN materials m ON m.course_id = p.course_id
                LEFT JOIN material_progress mp ON mp.material_id = m.id AND mp.buyer_id = p.buyer_id
                WHERE p.buyer_id = ? ORDER BY m.course_id, m.lesson_order, m.id', [$userId])->fetchAll();
            $byCourse = [];
            foreach ($libraryMaterials as $material) {
                $byCourse[$material['course_id']][] = $material;
            }
            foreach ($courses as $index => $item) {
                $courses[$index]['progress'] = lessonProgress(materialOutline($byCourse[$item['id']] ?? []));
            }
            break;

// Prepare the dashboard summary data.
        case 'admin':
            if (!$user['is_admin']) {
                failPage(403, 'This page is available to admins only.');
                break;
            }
            $overview = one('SELECT
                (SELECT COUNT(*) FROM users) AS accounts,
                COUNT(CASE WHEN is_published = TRUE AND archived_at IS NULL THEN 1 END) AS published,
                COUNT(CASE WHEN is_published = FALSE AND archived_at IS NULL THEN 1 END) AS drafts,
                (SELECT COUNT(*) FROM purchases) AS purchases
                FROM courses');
            $recentCourses = query('SELECT c.id, c.title, c.created_at, u.display_name AS seller,
                CASE WHEN c.archived_at IS NOT NULL THEN \'archived\'
                     WHEN c.is_published = TRUE THEN \'published\'
                     ELSE \'draft\' END AS listing_status
                FROM courses c JOIN users u ON u.id = c.seller_id
                ORDER BY c.created_at DESC, c.id DESC LIMIT 6')->fetchAll();
            $recentPurchases = query('SELECT c.title, p.price_paid, p.purchased_at
                FROM purchases p JOIN courses c ON c.id = p.course_id
                ORDER BY p.purchased_at DESC, p.buyer_id DESC, p.course_id DESC LIMIT 6')->fetchAll();
            break;

        case 'login':
        case 'register':
        case 'error':
            if ($page === 'error' && !isset($errorMessage)) {
                failPage(404, 'This page could not be found.');
            }
            break;

        default:
            failPage(404, 'This page could not be found.');
    }
} catch (Throwable $error) {
    error_log((string) $error);
    failPage(500, 'Something went wrong. Please try again.');
}

require dirname(__DIR__) . '/src/view.php';
