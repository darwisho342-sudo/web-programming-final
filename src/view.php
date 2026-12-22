<?php
$flash = $_SESSION['notice'] ?? null;
unset($_SESSION['notice']);

$titles = [
    'catalog' => 'Explore courses', 'course' => $course['title'] ?? 'Course',
    'seller' => 'Seller dashboard', 'edit' => $id ? (($course['is_published'] ?? false) ? 'Edit course' : 'Edit draft') : 'Create a course',
    'cart' => 'Your cart', 'library' => 'My library', 'saved' => 'Saved courses', 'login' => 'Sign in',
    'register' => 'Create an account', 'admin' => 'Admin dashboard', 'error' => 'Course Commons',
];

// Render the completed and total lesson counts as a progress bar.
function progressMeter(array $progress): void
{
    if (!$progress['total']) {
        return;
    }
    ?>
    <div class="lesson-progress">
        <span><?= esc($progress['completed']) ?> of <?= esc($progress['total']) ?> lessons complete</span>
        <progress aria-label="Lesson progress" value="<?= esc($progress['completed']) ?>" max="<?= esc($progress['total']) ?>"></progress>
    </div>
    <?php
}

// Build a reusable course card for the catalog or the learner library.
function courseCard(array $course, bool $library = false): void
{
    $category = $course['category'];
    $cover = match ($course['title']) {
        'Python Functions and Variables' => 'python-functions',
        'Git and GitHub Team Practice' => 'github',
        'SQL Queries for Beginners' => 'sql',
        'Java from the Ground Up' => 'java',
        default => match ($category) {
            'Programming' => 'python-data',
            'Mathematics' => 'calculus',
            'Design' => 'css-grid',
            'Science' => 'chemistry',
            default => 'study',
        },
    };
    $link = url('course', ['id' => $course['id']]);
    $progress = $course['progress'] ?? null;
    $label = 'Open course';
    if ($library && $progress['total']) {
        $label = $progress['next'] ? 'Continue learning' : 'Review course';
        if ($progress['next']) {
            $link .= '#material-' . $progress['next'];
        }
    }
    ?>
    <a class="course-card" href="<?= esc($link) ?>">
        <div class="course-cover">
            <img src="/images/<?= esc($cover) ?>.webp" alt="" width="416" height="416" loading="lazy" decoding="async">
            <span class="cover-category"><?= esc($category) ?></span>
            <?php if (!empty($course['has_video_preview'])): ?><span class="cover-video">Video preview</span><?php endif; ?>
        </div>
        <div class="course-content">
            <h3><?= esc($course['title']) ?></h3>
            <?php if ($library): ?><?php progressMeter($progress); ?><?php endif; ?>
            <div class="course-meta">
                <?php if (isset($course['seller'])): ?><p>By <?= esc($course['seller']) ?></p><?php endif; ?>
                <span class="price"><?= $library ? esc($label . ' ↗') : esc(money($course['price'])) ?></span>
            </div>
        </div>
    </a>
    <?php
}

// Render a reusable form button for a named action.
function actionForm(string $action, string $label, int $id = 0, string $class = 'button secondary', array $fields = []): void
{
    ?>
    <form method="post">
        <?= tokenField() ?>
        <input type="hidden" name="action" value="<?= esc($action) ?>">
        <input type="hidden" name="id" value="<?= esc($id) ?>">
        <?php foreach ($fields as $key => $value): ?>
            <input type="hidden" name="<?= esc($key) ?>" value="<?= esc($value) ?>">
        <?php endforeach; ?>
        <button class="<?= esc($class) ?>" type="submit"><?= esc($label) ?></button>
    </form>
    <?php
}
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="light dark">
    <title><?= esc($titles[$page]) ?> · Course Commons</title>
    <script src="/theme.js"></script>
    <link rel="stylesheet" href="/css/app.css">
    <?php if (isset($titles[$page])): ?><link rel="stylesheet" href="/css/<?= esc($page) ?>.css"><?php endif; ?>
    <script src="/app.js" defer></script>
</head>
<body>
<header class="site-header">
    <div class="shell header-inner">
        <a class="brand" href="/" aria-label="Course Commons home"><span class="brand-mark" aria-hidden="true">◈</span>Course Commons</a>
        <nav aria-label="Main navigation">
            <a href="/" <?= $page === 'catalog' ? 'aria-current="page"' : '' ?>>Explore</a>
            <?php if ($user): ?>
                <a href="<?= esc(url('seller')) ?>" <?= in_array($page, ['seller', 'edit'], true) ? 'aria-current="page"' : '' ?>>Sell</a>
                <a href="<?= esc(url('library')) ?>" <?= $page === 'library' ? 'aria-current="page"' : '' ?>>My library</a>
                <a href="<?= esc(url('cart')) ?>" <?= $page === 'cart' ? 'aria-current="page"' : '' ?>>Cart <span class="count"><?= count(cartIds()) ?></span></a>
                <a href="<?= esc(url('saved')) ?>" <?= $page === 'saved' ? 'aria-current="page"' : '' ?>>Saved courses</a>
                <?php if ($user['is_admin']): ?>
                    <a href="<?= esc(url('admin')) ?>" <?= $page === 'admin' ? 'aria-current="page"' : '' ?>>Admin</a>
                <?php endif; ?>
                <?php actionForm('logout', 'Sign out', 0, 'button quiet'); ?>
            <?php else: ?>
                <a href="<?= esc(url('login')) ?>">Sign in</a>
                <a class="button primary" href="<?= esc(url('register')) ?>">Create account</a>
            <?php endif; ?>
            <button type="button" class="theme-toggle" role="switch" aria-label="Dark mode"
                    aria-checked="false" title="Dark mode" hidden>
                <span class="theme-sun" aria-hidden="true">☀︎</span>
                <span class="theme-moon" aria-hidden="true">☾</span>
            </button>
        </nav>
    </div>
</header>
<main id="main" class="shell main">
    <?php if ($flash): ?><div class="flash <?= esc($flash[1]) ?>" role="status"><?= esc($flash[0]) ?></div><?php endif; ?>
    <?php /* Catalog landing page with search and course filters. */ if ($page === 'catalog'): ?>
        <section class="hero">
            <div class="hero-content">
                <h1>Learn from<br>one another<span>.</span></h1>
                <p>Explore study guides, worked examples, and practice materials from fellow students.</p>
                <form class="search" action="/" method="get" role="search">
                    <input type="hidden" name="page" value="catalog">
                    <?php if ($categoryId > 0): ?><input type="hidden" name="category" value="<?= esc($categoryId) ?>"><?php endif; ?>
                    <input type="hidden" name="sort" value="<?= esc($sort) ?>">
                    <?php if ($videoOnly): ?><input type="hidden" name="video" value="1"><?php endif; ?>
                    <label class="sr-only" for="catalog-search">Search by course title or subject</label>
                    <input id="catalog-search" name="q" value="<?= esc($search) ?>" placeholder="Course or subject">
                    <button class="button primary" type="submit">Search <span aria-hidden="true">↗</span></button>
                </form>
            </div>
            <div class="hero-art" aria-hidden="true">
                <img src="/images/study-together.webp" alt="" width="1200" height="800" fetchpriority="high">
            </div>
        </section>
        <section class="catalog">
            <div class="section-heading">
                <h2><?= $search !== '' ? 'Search results' : 'Explore courses' ?></h2>
                <span><?= count($courses) ?> <?= count($courses) === 1 ? 'course' : 'courses' ?></span>
            </div>
            <div class="catalog-controls">
                <div class="filters" aria-label="Filter courses">
                    <a class="<?= $categoryId === 0 ? 'selected' : '' ?>" href="<?= esc(url('catalog', ['q' => $search, 'sort' => $sort] + $videoFilter)) ?>">All subjects</a>
                    <?php foreach ($categories as $category): ?>
                        <a class="<?= $categoryId === (int) $category['id'] ? 'selected' : '' ?>" href="<?= esc(url('catalog', ['q' => $search, 'category' => $category['id'], 'sort' => $sort] + $videoFilter)) ?>"><?= esc($category['name']) ?></a>
                    <?php endforeach; ?>
                    <?php $videoLink = ['q' => $search, 'category' => $categoryId, 'sort' => $sort] + ($videoOnly ? [] : ['video' => '1']); ?>
                    <a class="<?= $videoOnly ? 'selected' : '' ?>" href="<?= esc(url('catalog', $videoLink)) ?>"
                       <?= $videoOnly ? 'aria-current="true" aria-label="Remove video preview filter"' : '' ?>>Has video preview</a>
                </div>
                <form class="sort-form" action="/" method="get">
                    <input type="hidden" name="page" value="catalog">
                    <input type="hidden" name="q" value="<?= esc($search) ?>">
                    <?php if ($categoryId > 0): ?><input type="hidden" name="category" value="<?= esc($categoryId) ?>"><?php endif; ?>
                    <?php if ($videoOnly): ?><input type="hidden" name="video" value="1"><?php endif; ?>
                    <label for="catalog-sort">Sort by</label>
                    <select id="catalog-sort" name="sort">
                        <?php foreach ($sortOptions as $value => $label): ?>
                            <option value="<?= esc($value) ?>" <?= $sort === $value ? 'selected' : '' ?>><?= esc($label) ?></option>
                        <?php endforeach; ?>
                    </select>
                    <button class="button secondary" type="submit">Apply</button>
                </form>
            </div>
            <?php if ($courses): ?>
                <div class="course-grid"><?php foreach ($courses as $item) { courseCard($item); } ?></div>
            <?php else: ?>
                <div class="empty">
                    <h3>No courses found</h3>
                    <?php if ($search !== ''): ?>
                        <p>No courses match “<?= esc($search) ?>”. Try another title or subject, or clear your filters.</p>
                    <?php elseif ($videoOnly): ?>
                        <p>No courses with a video preview match these filters. Try another subject or turn off the video filter.</p>
                    <?php elseif ($categoryId > 0): ?>
                        <p>There are no courses in this subject yet. Browse all subjects to see the full catalog.</p>
                    <?php else: ?>
                        <p>There are no course listings yet. Check back soon for new study materials.</p>
                    <?php endif; ?>
                    <a class="button secondary" href="/">Clear filters</a>
                </div>
            <?php endif; ?>
        </section>
    <?php /* Course details, lesson outline, and learner actions. */ elseif ($page === 'course'): ?>
        <a class="back" href="/">← Explore courses</a>
        <div class="detail-layout">
            <div>
                <div class="detail-header">
                    <span class="tag"><?= esc($course['category']) ?></span>
                    <h1><?= esc($course['title']) ?></h1>
                    <p>By <?= esc($course['seller']) ?></p>
                </div>
                <section class="panel">
                    <h2>About this course</h2>
                    <p class="description"><?= esc($course['description']) ?></p>
                </section>
                <?php if ($videoPreview && preg_match('/\A[A-Za-z0-9_-]{11}\z/', $videoPreview['video_id'])): ?>
                    <section class="panel">
                        <h2>Free video preview</h2>
                        <p><?= esc($videoPreview['title']) ?> by <?= esc($videoPreview['publisher']) ?></p>
                        <iframe class="video-preview" src="https://www.youtube-nocookie.com/embed/<?= esc($videoPreview['video_id']) ?>"
                                title="<?= esc($videoPreview['title']) ?>" loading="lazy"
                                referrerpolicy="strict-origin-when-cross-origin"
                                allow="encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe>
                        <a class="text-link" href="https://www.youtube.com/watch?v=<?= esc($videoPreview['video_id']) ?>">Watch on YouTube ↗</a>
                    </section>
                <?php endif; ?>
                <section class="panel course-outline">
                    <h2>Course outline</h2>
                    <?php if (!$materials): ?><p class="muted">No lessons have been added yet.</p><?php endif; ?>
                    <?php foreach ($outline as $section => $lessons): ?>
                        <div class="lesson-section">
                            <?php if ($section !== ''): ?><h3><?= esc($section) ?></h3><?php endif; ?>
                            <ul class="lesson-list">
                                <?php foreach ($lessons as $material): ?>
                                    <li class="list-row lesson-row" id="material-<?= esc($material['id']) ?>">
                                        <div class="lesson-name">
                                            <strong><?= esc($material['title']) ?></strong>
                                            <?php if ($course['purchased'] && $material['is_complete']): ?><span class="lesson-status">Complete</span><?php endif; ?>
                                        </div>
                                        <div class="actions lesson-actions">
                                            <?php if ($material['is_preview'] || $course['purchased'] || $ownsCourse): ?>
                                                <a class="text-link" href="<?= esc(url('material', ['id' => $material['id']])) ?>"><?= $material['is_preview'] ? 'Open preview' : 'Open material' ?> ↗</a>
                                            <?php else: ?>
                                                <span class="muted">Included with purchase</span>
                                            <?php endif; ?>
                                            <?php if ($course['purchased']): ?>
                                                <?php actionForm($material['is_complete'] ? 'lesson-incomplete' : 'lesson-complete', $material['is_complete'] ? 'Mark incomplete' : 'Mark complete', $id, 'button secondary', ['material_id' => $material['id']]); ?>
                                            <?php endif; ?>
                                        </div>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endforeach; ?>
                </section>
                <section class="panel course-reviews" id="reviews">
                    <h2>Buyer reviews</h2>
                    <?php if ($reviewStats['total']): ?>
                        <p class="rating-summary">
                            <span class="review-stars" style="--rating-fill: <?= (float) $reviewStats['average_rating'] * 20 ?>%" aria-hidden="true">★★★★★</span>
                            <strong><?= esc(number_format((float) $reviewStats['average_rating'], 1)) ?> / 5</strong>
                            · <?= esc($reviewStats['total']) ?> <?= (int) $reviewStats['total'] === 1 ? 'review' : 'reviews' ?></p>
                        <?php if ($reviewStats['total'] > count($reviews)): ?><p>Showing the 10 latest reviews.</p><?php endif; ?>
                        <ul class="review-list">
                            <?php foreach ($reviews as $review): ?>
                                <li>
                                    <div class="review-meta">
                                        <strong><?= esc($review['display_name']) ?></strong>
                                        <span class="rating-summary">
                                            <span class="review-stars" style="--rating-fill: <?= (int) $review['rating'] * 20 ?>%" aria-hidden="true">★★★★★</span>
                                            <?= esc($review['rating']) ?> / 5
                                        </span>
                                    </div>
                                    <?php if ($review['review_text'] !== ''): ?>
                                        <p class="description"><?= esc($review['review_text']) ?></p>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <p>No reviews yet.</p>
                    <?php endif; ?>
                    <?php if ($course['purchased']): ?>
                        <form class="stack review-form" method="post">
                            <?= tokenField() ?>
                            <input type="hidden" name="action" value="save-review">
                            <input type="hidden" name="id" value="<?= esc($id) ?>">
                            <fieldset class="rating-picker">
                                <legend>Rating</legend>
                                <div class="rating-options">
                                    <?php for ($rating = 1; $rating <= 5; $rating++): ?>
                                        <label class="rating-option">
                                            <input class="sr-only" type="radio" name="rating" value="<?= $rating ?>"
                                                   <?= (int) ($buyerReview['rating'] ?? 0) === $rating ? 'checked' : '' ?> required>
                                            <span class="rating-star" aria-hidden="true">★</span>
                                            <span class="sr-only"><?= $rating ?> <?= $rating === 1 ? 'star' : 'stars' ?></span>
                                        </label>
                                    <?php endfor; ?>
                                </div>
                            </fieldset>
                            <label>Your review (optional)
                                <textarea name="review_text" rows="4" maxlength="600"><?= esc($buyerReview['review_text'] ?? '') ?></textarea>
                            </label>
                            <button class="button primary" type="submit"><?= $buyerReview ? 'Update review' : 'Post review' ?></button>
                        </form>
                    <?php endif; ?>
                </section>
            </div>
            <aside class="panel purchase">
                <?php if ($course['purchased']): ?>
                    <h2>In your library</h2>
                    <?php progressMeter($progress); ?>
                    <?php if ($progress['next']): ?>
                        <a class="button primary" href="#material-<?= esc($progress['next']) ?>">Continue learning</a>
                    <?php endif; ?>
                    <a class="button secondary" href="<?= esc(url('library')) ?>">My library</a>
                <?php elseif ($ownsCourse): ?>
                    <h2><?= $course['is_published'] ? 'Your course' : 'Draft preview' ?></h2>
                    <?php if (!$course['is_published']): ?><p>Only you can see this course and its materials until it’s published.</p><?php endif; ?>
                    <?php if (!$course['archived_at']): ?><a class="button secondary" href="<?= esc(url('edit', ['id' => $id])) ?>">Edit listing</a><?php endif; ?>
                <?php else: ?>
                    <h2><?= esc(money($course['price'])) ?></h2><p>Includes access to all course materials.</p>
                    <?php if ($user): ?>
                        <?php actionForm('add-cart', 'Add to cart', $id, 'button primary'); ?>
                    <?php else: ?>
                        <a class="button primary" href="<?= esc(url('login')) ?>">Sign in to buy</a>
                    <?php endif; ?>
                <?php endif; ?>
                <?php if ($user && $course['is_published'] && $course['archived_at'] === null): ?>
                    <div class="course-bookmark">
                        <?php actionForm($isSaved ? 'remove-bookmark' : 'save-bookmark', $isSaved ? 'Remove from saved' : 'Save for later', $id); ?>
                    </div>
                <?php endif; ?>
            </aside>
        </div>
    <?php /* Shared account form for sign-in and registration. */ elseif ($page === 'login' || $page === 'register'): ?>
        <section class="panel auth <?= $page === 'register' ? 'register-panel' : 'login-panel' ?>">
            <h1><?= esc($titles[$page]) ?></h1>
            <form class="stack" method="post">
                <?= tokenField() ?><input type="hidden" name="action" value="<?= esc($page) ?>">
                <?php if ($page === 'register'): ?>
                    <label>Display name<input name="name" autocomplete="name" required maxlength="100"></label>
                <?php endif; ?>
                <?php if ($page === 'register'): ?>
                    <label>Email<input type="email" name="email" autocomplete="email" required maxlength="254"></label>
                <?php else: ?>
                    <label>Username or email<input name="identifier" autocomplete="username" required maxlength="254"></label>
                <?php endif; ?>
                <label>Password<input type="password" name="password" autocomplete="<?= $page === 'register' ? 'new-password' : 'current-password' ?>" required <?= $page === 'register' ? 'minlength="8"' : '' ?>></label>
                <button class="button primary" type="submit"><?= esc($titles[$page]) ?></button>
            </form>
            <p><?= $page === 'register' ? 'Already have an account?' : 'New to Course Commons?' ?>
                <a class="text-link" href="<?= esc(url($page === 'register' ? 'login' : 'register')) ?>"><?= $page === 'register' ? 'Sign in' : 'Create an account' ?></a>
            </p>
        </section>
    <?php /* Administrative dashboard tables. */ elseif ($page === 'admin'): ?>
        <header class="admin-heading">
            <div>
                <h1>Admin dashboard</h1>
                <p>Track your marketplace’s listings, accounts, and simulated purchases.</p>
            </div>
            <a class="button" href="<?= esc(url('catalog')) ?>">View catalog <span aria-hidden="true">↗</span></a>
        </header>

        <?php $metrics = [
            'published' => 'Published courses',
            'drafts' => 'Active drafts',
            'accounts' => 'Registered accounts',
            'purchases' => 'Simulated purchases',
        ]; ?>
        <dl class="admin-metrics" aria-label="Marketplace totals">
            <?php foreach ($metrics as $metric => $label): ?>
                <div class="admin-metric <?= esc($metric) ?>">
                    <dt><?= esc($label) ?></dt>
                    <dd><?= esc(number_format((int) $overview[$metric])) ?></dd>
                </div>
            <?php endforeach; ?>
        </dl>

        <div class="admin-activity">
            <section class="panel admin-panel">
                <h2>Recent listings</h2>
                <?php if (!$recentCourses): ?>
                    <p>No listings yet.</p>
                <?php else: ?>
                    <ul class="admin-rows">
                        <?php foreach ($recentCourses as $item): ?>
                            <li>
                                <div class="admin-row-copy">
                                    <?php if ($item['listing_status'] === 'published'): ?>
                                        <a class="admin-row-title" href="<?= esc(url('course', ['id' => $item['id']])) ?>"><?= esc($item['title']) ?></a>
                                    <?php else: ?>
                                        <span class="admin-row-title"><?= esc($item['title']) ?></span>
                                    <?php endif; ?>
                                    <span class="admin-row-detail">By <?= esc($item['seller']) ?></span>
                                </div>
                                <span class="admin-status <?= esc($item['listing_status']) ?>"><?= esc(ucfirst($item['listing_status'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
            <section class="panel admin-panel">
                <h2>Recent purchases</h2>
                <?php if (!$recentPurchases): ?>
                    <p>No purchases yet.</p>
                <?php else: ?>
                    <ul class="admin-rows">
                        <?php foreach ($recentPurchases as $purchase): ?>
                            <?php $when = new DateTimeImmutable($purchase['purchased_at']); ?>
                            <li>
                                <div class="admin-row-copy">
                                    <span class="admin-row-title"><?= esc($purchase['title']) ?></span>
                                    <time class="admin-row-detail" datetime="<?= esc($when->format('Y-m-d')) ?>"><?= esc($when->format('M j, Y')) ?></time>
                                </div>
                                <span class="admin-amount"><?= esc(money($purchase['price_paid'])) ?></span>
                            </li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
            </section>
        </div>
    <?php /* Seller dashboard listing the seller’s courses. */ elseif ($page === 'seller'): ?>
        <div class="page-heading section-heading">
            <h1>Seller dashboard</h1><a class="button primary" href="<?= esc(url('edit')) ?>">Create a course</a>
        </div>
        <section class="panel seller-sales" aria-labelledby="seller-sales-heading">
            <h2 id="seller-sales-heading">Sales summary</h2>
            <p>All-time simulated purchases, including sales from archived listings.</p>
            <dl class="seller-sales-grid">
                <div><dt>Purchases</dt><dd><?= esc(number_format((int) $sellerSales['purchase_count'])) ?></dd></div>
                <div><dt>Simulated revenue</dt><dd><?= esc(money($sellerSales['sales_total'])) ?></dd></div>
                <div><dt>Courses sold</dt><dd><?= esc(number_format((int) $sellerSales['courses_sold'])) ?></dd></div>
            </dl>
        </section>
        <?php if (!$courses): ?><div class="empty"><h2>No listings yet</h2><p>Create a draft to start preparing your first course.</p></div><?php endif; ?>
        <?php foreach ($courses as $item): ?>
            <div class="panel list-row seller-row">
                <div><h2><?= esc($item['title']) ?></h2><span class="muted"><?= esc($item['category']) ?> · <?= esc(money($item['price'])) ?> · <?= $item['is_published'] ? 'Published' : 'Draft' ?></span></div>
                <div class="actions">
                    <a class="button secondary" href="<?= esc(url('course', ['id' => $item['id']])) ?>"><?= $item['is_published'] ? 'View' : 'Preview' ?></a>
                    <a class="button secondary" href="<?= esc(url('edit', ['id' => $item['id']])) ?>">Edit</a>
                </div>
                <div class="seller-listing-sales">
                    <span><?= esc(number_format((int) $item['purchase_count'])) ?> <?= (int) $item['purchase_count'] === 1 ? 'purchase' : 'purchases' ?></span>
                    <strong><?= esc(money($item['sales_total'])) ?></strong>
                </div>
            </div>
        <?php endforeach; ?>
    <?php /* Course editor and lesson management forms. */ elseif ($page === 'edit'): ?>
        <?php
        $hasPreview = (bool) array_filter($materials, static fn(array $material): bool => (bool) $material['is_preview']);
        $workflowStep = !$id ? 1 : (($course['is_published'] ?? false) ? 4 : ($hasPreview ? 3 : 2));
        $listingSteps = [
            ['Details', 'Save the title, subject, description, and price.'],
            ['Preview', 'Upload a sample students can open before buying.'],
            ['Publish', 'Make your finished listing visible in the catalog.'],
        ];
        ?>
        <a class="back" href="<?= esc(url('seller')) ?>">← Seller dashboard</a>
        <h1 class="page-heading"><?= esc($titles[$page]) ?></h1>
        <nav class="listing-progress" aria-label="Course listing progress">
            <ol>
                <?php foreach ($listingSteps as $index => [$label, $description]): ?>
                    <?php
                    $step = $index + 1;
                    $isCurrent = $workflowStep === $step;
                    $isComplete = $workflowStep > $step;
                    ?>
                    <li class="listing-step<?= $isCurrent ? ' is-current' : '' ?><?= $isComplete ? ' is-complete' : '' ?>" <?= $isCurrent ? 'aria-current="step"' : '' ?>>
                        <span class="step-marker" aria-hidden="true"><?= $isComplete ? '✓' : $step ?></span>
                        <span class="step-copy">
                            <strong><?= esc($label) ?></strong>
                            <span><?= esc($description) ?></span>
                            <span class="step-state"><?= $isComplete ? 'Complete' : ($isCurrent ? 'In progress' : 'Next') ?></span>
                        </span>
                    </li>
                <?php endforeach; ?>
            </ol>
        </nav>
        <div class="detail-layout">
            <section class="panel">
                <h2>Listing details</h2>
                <form class="stack" method="post">
                    <?= tokenField() ?><input type="hidden" name="action" value="save-course"><input type="hidden" name="id" value="<?= esc($id) ?>">
                    <label>Course title<input name="title" required maxlength="180" value="<?= esc($course['title']) ?>"></label>
                    <label>Subject
                        <select name="category" required>
                            <option value="">Choose a subject</option>
                            <?php foreach ($categories as $category): ?>
                                <option value="<?= esc($category['id']) ?>" <?= (int) $course['category_id'] === (int) $category['id'] ? 'selected' : '' ?>><?= esc($category['name']) ?></option>
                            <?php endforeach; ?>
                        </select>
                    </label>
                    <div>
                        <label>Description
                            <textarea id="course-description" name="description" rows="6" maxlength="8000" aria-describedby="description-count" required><?= esc($course['description']) ?></textarea>
                        </label>
                        <span id="description-count" class="muted" hidden></span>
                    </div>
                    <label>Price (USD)<input name="price" type="number" required min="0" max="99999999.99" step="0.01" value="<?= esc($course['price']) ?>"></label>
                    <button class="button primary" type="submit"><?= $course['is_published'] ? 'Save changes' : 'Save draft' ?></button>
                </form>
            </section>
            <?php if ($id): ?>
                <div>
                    <section class="panel">
                        <h2>Materials</h2>
                        <?php if (!$course['is_published']): ?><p>Mark at least one material as a preview before publishing.</p><?php endif; ?>
                        <form class="stack" method="post" enctype="multipart/form-data">
                            <?= tokenField() ?><input type="hidden" name="action" value="upload"><input type="hidden" name="id" value="<?= esc($id) ?>">
                            <label>Material title<input name="title" required maxlength="180"></label>
                            <label>File <span class="muted">(PDF, TXT, or MP4, up to 10 MB)</span><input type="file" name="material" accept=".pdf,.txt,.mp4" required></label>
                            <label class="check"><input name="preview" type="checkbox" value="1"> Make available as a public preview</label>
                            <button class="button secondary" type="submit">Upload material</button>
                        </form>
                        <?php if ($materials): ?>
                            <div class="outline-instructions">
                                <h3>Organize lessons</h3>
                                <p>Use the same section name to group lessons. Lower positions appear first.</p>
                            </div>
                        <?php endif; ?>
                        <?php foreach ($materials as $material): ?>
                            <div class="material-row" id="outline-<?= esc($material['id']) ?>">
                                <a class="text-link" href="<?= esc(url('material', ['id' => $material['id']])) ?>"><?= esc($material['title']) ?></a>
                                <div class="actions">
                                    <?php actionForm('material-preview', $material['is_preview'] ? 'Make private' : 'Make preview', $id, 'button quiet', ['material_id' => $material['id']]); ?>
                                    <?php actionForm('material-remove', 'Remove', $id, 'button quiet danger', ['material_id' => $material['id']]); ?>
                                </div>
                                <form class="stack outline-form" method="post">
                                    <?= tokenField() ?>
                                    <input type="hidden" name="action" value="material-outline">
                                    <input type="hidden" name="id" value="<?= esc($id) ?>">
                                    <input type="hidden" name="material_id" value="<?= esc($material['id']) ?>">
                                    <label>Section<input name="section_title" value="<?= esc($material['section_title']) ?>" maxlength="100" placeholder="Optional"></label>
                                    <label>Position<input name="lesson_order" type="number" min="1" max="9999" value="<?= esc($material['lesson_order']) ?>" required></label>
                                    <button type="submit" class="button secondary">Save outline</button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </section>
                    <?php if (!$course['is_published']): ?>
                        <section class="panel">
                            <h2>Publish course</h2>
                            <p>Publishing makes the saved listing and its previews visible to students.</p>
                            <div class="actions">
                                <a class="button secondary" href="<?= esc(url('course', ['id' => $id])) ?>">Preview draft</a>
                                <?php actionForm('publish-course', 'Publish', $id, 'button primary'); ?>
                            </div>
                        </section>
                    <?php endif; ?>
                    <section class="panel">
                        <h2><?= $course['is_published'] ? 'Remove listing' : 'Remove draft' ?></h2>
                        <?php if ($course['is_published']): ?><p>Students who already purchased this course keep access.</p><?php endif; ?>
                        <?php actionForm('archive', $course['is_published'] ? 'Remove from catalog' : 'Remove draft', $id, 'button secondary danger'); ?>
                    </section>
                </div>
            <?php endif; ?>
        </div>
    <?php /* Show selected courses and the checkout action. */ elseif ($page === 'cart'): ?>
        <h1 class="page-heading">Your cart</h1>
        <?php if (!$courses): ?>
            <div class="empty"><h2>Your cart is empty</h2><p>Add a course to continue to simulated checkout.</p><a class="button primary" href="/">Explore courses</a></div>
        <?php else: ?>
            <div class="detail-layout">
                <section class="panel">
                    <?php foreach ($courses as $item): ?>
                        <div class="list-row">
                            <div><a class="text-link" href="<?= esc(url('course', ['id' => $item['id']])) ?>"><?= esc($item['title']) ?></a><div class="muted"><?= esc($item['category']) ?></div></div>
                            <div class="actions"><strong><?= esc(money($item['price'])) ?></strong><?php actionForm('remove-cart', 'Remove', (int) $item['id'], 'button quiet'); ?></div>
                        </div>
                    <?php endforeach; ?>
                </section>
                <aside class="panel cart-summary"><h2><?= esc(money(array_sum(array_column($courses, 'price')))) ?></h2><p>This is a simulated checkout. No payment details are collected.</p><?php actionForm('checkout', 'Confirm purchase', 0, 'button primary'); ?></aside>
            </div>
        <?php endif; ?>
    <?php /* Display courses bookmarked by the learner. */ elseif ($page === 'saved'): ?>
        <h1 class="page-heading">Saved courses</h1>
        <?php if ($courses): ?>
            <div class="course-grid">
                <?php foreach ($courses as $item): ?>
                    <article class="saved-course">
                        <?php courseCard($item); ?>
                        <?php actionForm('remove-bookmark', 'Remove from saved', (int) $item['id'], 'button secondary', ['from' => 'saved']); ?>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="empty"><h2>No saved courses yet</h2><p>Save a course to come back to it later.</p><a class="button primary" href="/">Explore courses</a></div>
        <?php endif; ?>
    <?php /* Display purchased courses and learning progress. */ elseif ($page === 'library'): ?>
        <h1 class="library-heading">My library</h1>
        <?php if ($courses): ?>
            <div class="course-grid"><?php foreach ($courses as $item) { courseCard($item, true); } ?></div>
        <?php else: ?>
            <div class="empty"><h2>No courses in your library yet</h2><p>Your purchases will appear here.</p><a class="button primary" href="/">Explore courses</a></div>
        <?php endif; ?>
    <?php else: ?>
        <div class="empty error-panel"><h1><?= esc(http_response_code()) ?></h1><p><?= esc($errorMessage) ?></p><a class="button secondary" href="/">Back to courses</a></div>
    <?php endif; ?>
</main>
<footer><div class="shell">Course Commons <span>Student-to-student marketplace</span></div></footer>
</body>
</html>
